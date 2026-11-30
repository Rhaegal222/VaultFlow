<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\ManualIngressDeclaration;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Internal historical identity inspection, not an authorized read endpoint
 * or replay/issuance grant. Future callers must first retain current device
 * authorization in the SAME outer transaction. No credential checks here.
 */
final class ManualIngressHistory
{
    public function __construct(private readonly ManualIngressIdentity $identity) {}

    /**
     * Null only when neither reserved record exists; exact posting UUID when
     * both records match; otherwise reject. Locks survive the caller's
     * transaction. A historical match does not establish current eligibility.
     */
    public function inspectLocked(User $owner, ManualIngressDeclaration $declaration): ?string
    {
        // Match the transaction boundary of the proposed P5 retained guard.
        // A nested savepoint may release locks on rollback, and a different
        // connection or an older snapshot cannot establish replay visibility.
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 1
            || ! $db->getPdo()->inTransaction() || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db || (new Asset())->getConnection() !== $db
            || $db->selectOne('SHOW transaction_isolation')->transaction_isolation !== 'read committed') {
            throw new LogicException('Manual ingress history requires a retained transaction.');
        }
        $ownerId = (int) $owner->getKey();
        if ($ownerId <= 0) {
            $this->reject();
        }
        User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
        $ids = [$declaration->assetId];
        if ($declaration->counterAssetId !== null) {
            $ids[] = $declaration->counterAssetId;
        }
        sort($ids, SORT_STRING);
        $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $ids)
            ->orderBy('id')->lockForUpdate()->pluck('id')->all();
        if ($owned !== $ids) {
            $this->reject();
        }

        $keys = $this->identity->keys($ownerId, $declaration);
        $receipt = DB::table('manual_ingress_receipts')->where('user_id', $ownerId)
            ->where('operation_id', $declaration->operationId)->first();
        $posting = DB::table('ledger_postings')->where('user_id', $ownerId)
            ->where('operation_key', $keys['operation_key'])->first();
        if ($receipt === null && $posting === null) {
            return null;
        }
        if ($receipt === null || $posting === null
            || ! $this->identity->matches($ownerId, $declaration, $receipt, $posting)) {
            $this->reject();
        }

        return $posting->id;
    }

    private function reject(): never
    {
        throw ValidationException::withMessages(['ledger' => ['Manual ingress history conflicts or account scope is invalid.']]);
    }
}
