<?php

namespace App\Enums;

enum LedgerEntryDirection: string {
    case Credit = 'credit';
    case Debit  = 'debit';
}
