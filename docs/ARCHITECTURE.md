# Architecture

## Goal

Build a safe, auditable revenue ledger for instructor earnings, refunds, and payouts.

## Core decisions

- Store all money as integer cents.
- Use enum-backed statuses instead of free text.
- Snapshot payment economics on the subscription payment record.
- Keep ledger entries immutable after creation.
- Model payouts separately from balance rows so the ledger stays auditable.
- Separate operational records from accounting records. Payments, refunds, payout attempts, and ledger entries are not collapsed into one table because they represent different business events.
- Keep balances as derived aggregates that are updated transactionally, while preserving the ledger as the source of truth for audit and investigation.
- Use explicit foreign keys with restrictive deletes for money-moving records. Financial history should not disappear because a parent record was deleted.
- Index high-cardinality lookup paths such as instructor, subscription, payment, payout, status, and currency fields because the expected scale is large.
- Keep provider attempts as a first-class table so retries, timeouts, and later reconciliation are observable.

## Data model

- `subscription_plans` define term length, price, and platform fee basis points.
- `subscriptions` track a student's active term.
- `subscription_payments` store provider references, payment status, and economics snapshots.
- `subscription_course_accesses` connect a subscription to instructor-owned courses with allocation weights.
- `instructor_ledger_entries` record earned revenue, refunds, and adjustments.
- `instructor_balances` aggregate earned, available, locked, paid, refunded, and recoverable cents.
- `payouts` represent a payout batch for one instructor and currency.
- `payout_items` link payout rows to ledger entries.
- `payment_provider_attempts` store provider attempts and outcomes.
- `refunds` store refund events and reverse the affected revenue safely.

## Database design rationale

The schema is intentionally normalized around the financial lifecycle:

- subscription payment received
- revenue allocated to instructors
- balance made available
- payout created and locked
- provider attempt recorded
- payout confirmed, failed, or left for reconciliation

I chose this design because each step can fail independently. If these events were stored as simple columns on one record, it would be harder to audit partial failures, retried jobs, duplicate schedules, or provider uncertainty.

The balance table exists for fast reads in the Filament screen and payout command, but it is not the only proof of money movement. Ledger entries and payout items preserve the detailed audit trail.

Restrictive foreign keys are used on financial tables because deleting a plan, subscription, instructor, or payment after money has been allocated would corrupt the historical record. In production, those records should be archived or disabled rather than deleted.

## Revenue allocation

1. Accept only paid subscription payments.
2. Compute the instructor share from the payment snapshot.
3. Split the instructor share across all course access rows using weighted allocation.
4. Distribute any rounding remainder deterministically.
5. Write one ledger entry per instructor.
6. Update instructor balances in the same transaction.

The allocation uses the payment snapshot instead of reading the current plan values. This is important because a plan price or platform fee can change later, but already-paid money must remain calculated using the rules that existed at payment time.

Rounding is handled in cents with deterministic remainder distribution. That avoids losing money or creating fractional cents when a payment is split across multiple instructors.

## Payout idempotency

- Payout creation locks the balance row before selecting payable ledger entries.
- Each payout gets a unique idempotency key.
- A ledger entry can only be attached to one payout item.
- The payout command dispatches both newly created payouts and existing pending/processing payouts.
- Jobs are safe to retry because the final state is reconciled from the provider result.

The important decision here is that payout creation and payout execution are separate. Creating the payout reserves money by moving it from available to locked. Processing the payout talks to the provider. This means a crash after payout creation does not lose the payable amount, and a retry can continue from the locked payout.

This also protects against overlapping schedulers. If two payout runs happen at the same time, row locks and payout item ownership prevent the same ledger entry from being paid twice.

## Provider timeout handling

- The mock provider can time out after a successful transfer.
- The payout job records every provider attempt.
- A timeout keeps the payout in a retryable processing state.
- Reconciliation uses the provider idempotency key to resolve the final state without double-paying.

I intentionally did not treat timeout as failure. A timeout is unknown: the provider may have already moved the money. Marking it failed immediately would return the money to the instructor balance and risk a second transfer. Keeping it as processing is safer until the provider status can be checked.

## Refund handling

- Refunds create reversing ledger entries.
- Refund allocation respects the same instructor/course relationships used for the original payment.
- Balance fields are updated so earned, available, paid, refunded, and recoverable values remain consistent.

Refunds are handled as accounting events instead of editing the original revenue entries. This keeps the original allocation visible and records the correction separately. If the instructor has already been paid, the refund can create recoverable balance instead of pretending the payout never happened.

## Filament UI

- A custom read-only admin area shows instructor balances and payout history.
- Default resource screens were not exposed.
- The UI uses a custom stylesheet so the tables and controls occupy the full viewport width.

## Scaling considerations

- The design uses integer math and transactional updates for correctness.
- Indexes on foreign keys and status columns support larger record counts.
- The ledger remains append-only, which makes auditing and backfills safer.
- Queue processing can be scaled horizontally because payout processing is idempotent.
- Read-heavy screens use aggregate balance rows instead of scanning the full ledger every time.
- Large ledger tables can be partitioned later by date or payment period without changing the business model.
- Provider attempts are append-only, which makes operational debugging possible without mutating historical attempts.

## Known limitations

- The mock provider is deterministic enough for testing but not a real provider integration.
- The current demo data is intentionally small.
- The UI is read-only by design for this quest.

## Future improvement

- Add richer reconciliation tooling for stuck payouts.
- Add operational dashboards for payout latency and failure rates.
- Add support for plan changes mid-term with proration and re-allocation rules.

## Plan changes mid-term

If a student upgrades or changes plan partway through a term, the safe approach is to:

- close the current pricing window at the change timestamp
- compute a prorated reversal for the unused portion of the old plan
- create a new payment snapshot for the new plan
- re-run revenue allocation only for the affected time slices
- keep both the old and new allocations in the ledger so the audit trail stays intact
