<?php

namespace App\Models;

use App\Enums\SubscriptionPaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPayment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status'                     => SubscriptionPaymentStatus::class,
        'amount_cents'               => 'integer',
        'platform_fee_bps'           => 'integer',
        'platform_fee_cents'         => 'integer',
        'instructor_share_cents'     => 'integer',
        'allocation_remainder_cents' => 'integer',
        'paid_at'                    => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(InstructorLedgerEntry::class);
    }
}
