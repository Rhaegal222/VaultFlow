<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Reuse the posting authority's authenticated source basis; no new posting is made. */
final class DocumentaryClassificationBasis
{
    public function matches(User $owner, object $posting): bool
    {
        if ($posting->provenance !== 'p2_standalone' || $posting->kind !== 'withdrawal'
            || ! in_array($posting->source_kind, ['card_payment', 'tax'], true)) {
            return false;
        }
        try {
            $basis = app(LedgerJournal::class)->prepareStatementMovement(
                $owner, $posting->canonical_movement_id, $posting->operation_key
            );

            return hash_equals($posting->payload_digest, $basis->payloadDigest);
        } catch (ValidationException) {
            return false;
        }
    }
}
