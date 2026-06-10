# Instructor Revenue Ledger

Laravel 11 implementation of the "Instructor Revenue Ledger" quest.

## What is included

- Database schema and migrations for subscriptions, instructor balances, payouts, refunds, and provider attempts
- Revenue allocation service for subscription payments
- Payout creation and processing pipeline with queued jobs
- Mock payment provider with success, failure, and timeout behavior
- Seeders for demo data
- One read-only Filament area for instructor balances and payout history
- Pest tests for the core money-flow logic and payout failure scenarios

## Setup

If you use Herd, keep the project inside your Herd-managed directory and open it from there.

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan migrate:fresh --seed
```

Make sure your `.env` points to a valid local database before running migrations.

If you want the payout queue to settle locally, run:

```bash
php artisan payouts:run
php artisan queue:work --once --stop-when-empty
```

To run the app locally:

```bash
php artisan serve
```

Or use Herd if it is already managing the project.

## Test

```bash
php artisan test
```

The test suite covers:

- weighted revenue allocation and rounding
- allocation idempotency
- rejecting unpaid payments
- running payout creation twice without double-reserving ledger entries
- retrying the same payout job without double-paying
- provider timeout after accepted transfer
- permanent provider failure returning locked funds to available balance

## Demo data

The seeders create:

- one admin user
- subscription plans
- instructors and courses
- students, subscriptions, and paid subscription payments
- instructor ledger entries and balances
- refunds
- payouts and payout items

## Documentation

- [Architecture notes](docs/ARCHITECTURE.md)
- [AI usage notes](docs/AI_USAGE.md)

## Filament pages

- [Instructor Revenue]({{localhost}}/admin/instructor-revenue)
- [Instructor Balances]({{localhost}}/admin/instructor-balances)
- [Payout History]({{localhost}}/admin/payout-history)

## Assumptions

- Money is stored in integer cents.
- Revenue is allocated from paid subscription payments only.
- Platform fee and instructor share are snapshotted on the payment record.
- Payouts are idempotent and can be retried safely.
- The mock provider may succeed, fail, or time out after success, so the system relies on status reconciliation and idempotency keys.
