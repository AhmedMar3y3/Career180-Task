<?php

namespace App\Enums;

enum LedgerEntryType: string {
    case RevenueShare      = 'revenue_share';
    case RefundReversal    = 'refund_reversal';
    case PayoutReservation = 'payout_reservation';
    case PayoutRelease     = 'payout_release';
    case Adjustment        = 'adjustment';
}
