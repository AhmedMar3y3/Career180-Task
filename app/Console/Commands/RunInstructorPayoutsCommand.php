<?php

namespace App\Console\Commands;

use App\Models\Payout;
use App\Enums\PayoutStatus;
use Illuminate\Console\Command;
use App\Services\PayoutCreationService;
use App\Jobs\ProcessInstructorPayoutJob;

class RunInstructorPayoutsCommand extends Command
{
    protected $signature = 'payouts:run {--instructor-id= : Limit payout creation to one instructor}';

    protected $description = 'Create and dispatch pending instructor payouts.';

    public function handle(PayoutCreationService $payoutCreationService): int
    {
        $instructorId = $this->option('instructor-id');
        $payouts = $payoutCreationService->createPendingPayouts(
            $instructorId === null ? null : (int) $instructorId,
        );

        $existingPayoutIds = Payout::query()
            ->whereIn('status', [PayoutStatus::Pending, PayoutStatus::Processing])
            ->when($instructorId !== null, fn ($query) => $query->where('instructor_id', (int) $instructorId))
            ->pluck('id');

        $payoutIds = collect($payouts)
            ->pluck('id')
            ->merge($existingPayoutIds)
            ->unique()
            ->values();

        foreach ($payoutIds as $payoutId) {
            ProcessInstructorPayoutJob::dispatch($payoutId);
        }

        $this->info(sprintf('Dispatched %d payout job(s).', $payoutIds->count()));

        return self::SUCCESS;
    }
}
