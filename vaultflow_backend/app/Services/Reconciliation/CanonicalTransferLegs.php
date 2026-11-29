<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\TransferLeg;
use Illuminate\Support\Facades\Crypt;

/** Internal adapter: projection must originate from the owner-authorized registry. */
final class CanonicalTransferLegs
{
    /** @return array<string,TransferLeg> */
    public function fromProjection(int $ownerId, array $projection): array
    {
    $legs = [];
    foreach ($projection['movements'] as $row) {
        $eligible = true;
        foreach ($row['source_evidence'] as $encrypted) {
            $evidence = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $kind = $evidence['kind'] ?? 'unclassified';
            if (! in_array($kind, ['unclassified', 'transfer', 'internal_transfer'], true)) {
                $eligible = false;
            }
        }
        $legs[$row['id']] = new TransferLeg($ownerId, $row['id'], $row['asset_id'], $row['booking_date'],
            new MinorAmount($row['amount_minor'], $row['currency'], $row['currency_scale']), $eligible);
    }
        return $legs;
    }
}
