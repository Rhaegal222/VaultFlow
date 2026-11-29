<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerOperation: string
{
    case Opening = 'opening';
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case Set = 'set';
    case Transfer = 'transfer';
}
