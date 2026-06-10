<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount_cents' => 'integer',
    ];

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function instructorLedgerEntry(): BelongsTo
    {
        return $this->belongsTo(InstructorLedgerEntry::class);
    }
}
