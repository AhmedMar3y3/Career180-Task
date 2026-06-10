<?php

namespace App\Services\Payments;

use App\Enums\PaymentProviderAttemptStatus;

class PayoutTransferResult
{
    public function __construct(
        public readonly PaymentProviderAttemptStatus $status,
        public readonly ?string $providerTransferId = null,
        public readonly ?array $payload = null,
        public readonly ?string $errorMessage = null,
    ) {}
}
