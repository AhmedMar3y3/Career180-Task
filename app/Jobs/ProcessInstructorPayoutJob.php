<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use App\Services\PayoutProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class ProcessInstructorPayoutJob implements ShouldQueue
{
    use Queueable;
    use Dispatchable;
    use SerializesModels;
    use InteractsWithQueue;

    public int $tries = 5;

    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $payoutId,
    ) {}

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('payout:'.$this->payoutId))->expireAfter(600),
        ];
    }

    public function handle(PayoutProcessingService $payoutProcessingService): void
    {
        $payoutProcessingService->process($this->payoutId);
    }
}
