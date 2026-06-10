<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payout extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status'       => PayoutStatus::class,
        'amount_cents' => 'integer',
        'locked_at'    => 'datetime',
        'confirmed_at' => 'datetime',
        'failed_at'    => 'datetime',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayoutItem::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentProviderAttempt::class);
    }
}
