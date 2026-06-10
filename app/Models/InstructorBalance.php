<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstructorBalance extends Model
{
    protected $guarded = [];

    protected $casts = [
        'earned_cents'     => 'integer',
        'paid_cents'       => 'integer',
        'refunded_cents'   => 'integer',
        'recoverable_cents' => 'integer',
        'available_cents'  => 'integer',
        'locked_cents'     => 'integer',
        'last_activity_at' => 'datetime',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }
}
