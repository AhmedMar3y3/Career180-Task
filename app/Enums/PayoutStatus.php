<?php

namespace App\Enums;

enum PayoutStatus: string {
    case Pending    = 'pending';
    case Locked     = 'locked';
    case Processing = 'processing';
    case Paid       = 'paid';
    case Failed     = 'failed';
}
