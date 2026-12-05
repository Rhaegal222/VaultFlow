<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use App\Services\Documents\ExactMoney;
use InvalidArgumentException;

final readonly class TransferLeg
{
    public function __construct(
        public int $ownerId,
        public string $id,
        public string $accountId,
        public string $bookedOn,
        public MinorAmount $amount,
        public bool $eligible = true,
    ) {
        DateRange::date($bookedOn);
        if ($ownerId < 1 || trim($id) === '' || trim($accountId) === ''
            || $amount->minor === 0 || abs($amount->minor) > ExactMoney::MAX_MINOR) {
            throw new InvalidArgumentException('Invalid transfer leg.');
        }
    }
}
