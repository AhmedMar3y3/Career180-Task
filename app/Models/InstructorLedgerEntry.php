<?php

namespace App\Models;

use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InstructorLedgerEntry extends Model
{
    protected $guarded = [];

    protected $casts = [
        'type'         => LedgerEntryType::class,
        'direction'    => LedgerEntryDirection::class,
        'amount_cents' => 'integer',
        'earned_from'  => 'datetime',
        'earned_to'    => 'datetime',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function subscriptionPayment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function payoutItem(): HasOne
    {
        return $this->hasOne(PayoutItem::class);
    }
}
