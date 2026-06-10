<?php

namespace App\Models;

use App\Enums\PaymentProviderAttemptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProviderAttempt extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status'           => PaymentProviderAttemptStatus::class,
        'request_payload'  => 'array',
        'response_payload' => 'array',
        'attempted_at'     => 'datetime',
    ];

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}
