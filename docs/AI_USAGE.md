# AI Usage

## How AI was used

I used AI as a pair-programmer for implementation, review, and documentation support.

## Main workflows

- Designing the ledger schema and payout flow
- Refining idempotency and timeout handling
- Writing seeders and read-only Filament screens
- Verifying the payout flow with tests and command runs
- Drafting the submission documentation
- Reviewing the migrations and models against the final schema
- Improving the Filament UI after manual browser review

## What was generated vs manually owned

- AI-assisted:
  - initial structure for some services, seeders, and UI scaffolding
  - documentation drafts
  - test case shaping
  - identifying edge cases to check, such as duplicate payout runs and provider timeouts
- Manually owned and refined:
  - the final schema choices
  - the money-flow rules
  - the retry and idempotency behavior
  - the payout command flow
  - the Filament presentation
  - the final wording and cleanup
  - deciding what should be stored as audit history versus aggregate state

## Engineering decisions I made

- Use integer cents instead of decimal floats
- Snapshot economics on each payment
- Keep the ledger append-only
- Use enums for state
- Separate payout creation from payout processing
- Treat timeout as an uncertain state, not a success or failure
- Separate subscription payments, ledger entries, balances, payouts, payout items, provider attempts, and refunds into distinct tables
- Use restrictive foreign keys for financial records instead of cascading deletes
- Use aggregate instructor balances for fast reads while preserving ledger entries as the audit source
- Lock balance rows when creating payouts to prevent overlapping payout schedules from reserving the same money
- Record provider attempts separately so every retry and timeout remains visible
- Handle refunds as reversing ledger/accounting entries instead of editing original revenue rows

## What makes this solution deliberate

- It favors auditability over shortcuts.
- It keeps the provider interaction idempotent.
- It handles retries without creating duplicate payouts.
- It includes documentation and seed data for reviewability.
- It separates "money is owed" from "money is reserved for payout" and "money has actually been paid."
- It keeps uncertain provider outcomes in a retryable/reconcilable state instead of assuming failure.

## Trade-offs I chose

- Read-only Filament screens instead of an editable admin tool
- A mock provider instead of a real payment integration
- Small demo data with strong flow coverage instead of large synthetic volume
- Explicit ledger rows instead of derived balances only
- Balance rows are updated transactionally for performance, while the ledger remains the audit trail.
- The current implementation focuses on the required money core instead of building a full LMS UI.

## AI suggestions I rejected or changed

- I avoided storing money as decimal database values for business calculations and used integer cents instead.
- I avoided treating provider timeouts as failed payouts, because that can double-pay instructors.
- I avoided relying only on a balance table without ledger entries, because that would make audits and corrections weaker.
- I avoided exposing full editable Filament resources for financial records, because the quest only requires read-only visibility and editing money rows manually would be risky.
