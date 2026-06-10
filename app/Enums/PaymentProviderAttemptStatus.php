<?php

namespace App\Enums;

enum PaymentProviderAttemptStatus: string {
    case Pending   = 'pending';
    case Succeeded = 'succeeded';
    case Failed    = 'failed';
    case TimedOut  = 'timed_out';
}
