<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Explicit reviewed full-credit allocation; no matching by amount or description. */
final class RefundLinkRegistry
{
    public function link(User $owner, string $assetId, string $refundId, string $expenseId, string $classificationId,
        string $operationKey, string $reason): array
    {
        $reason = trim($reason);
        foreach ([$refundId, $expenseId, $classificationId] as $id) {
            if (! Str::isUuid($id) || strtolower($id) !== $id) {
                $this->fail();
            }
        }
        if (! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey) || $reason === '' || strlen($reason) > 1024) {
            $this->fail();
        }
        $digest = hash('sha256', json_encode([1, $assetId, $refundId, $expenseId, $classificationId, $reason], JSON_THROW_ON_ERROR));

        return app(FinancialAnalyticsService::class)->withScope($owner, [$assetId], function () use (
            $owner, $assetId, $refundId, $expenseId, $classificationId, $operationKey, $reason, $digest
        ): array {
            $ownerId = (int) $owner->getKey();
            $r = $this->posting($ownerId, $refundId);
            $e = $this->posting($ownerId, $expenseId);
            if ($r->asset_id !== $assetId || $e->asset_id !== $assetId) {
                throw new ModelNotFoundException();
            }
            $prior = DB::table('ledger_refund_links')->where('user_id', $ownerId)->where('operation_key', $operationKey)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }

                return ['id' => $prior->id, 'replayed' => true];
            }
            if (! $this->eligible($owner, $r, $e, $classificationId)
                || DB::table('ledger_refund_links')->where('refund_id', $refundId)->exists()
                || DB::table('ledger_period_closures')->where('user_id', $ownerId)->where('asset_id', $assetId)
                    ->where('month_start', '>=', substr($r->booked_on, 0, 7).'-01')->exists()) {
                $this->fail();
            }
            $used = DB::table('ledger_refund_links as l')->join('ledger_postings as p', 'p.id', '=', 'l.refund_id')
                ->where('l.user_id', $ownerId)->where('l.expense_id', $expenseId)->selectRaw('COALESCE(sum(p.delta_minor),0)::text AS used')->first()->used;
            if (bccomp(bcadd($used, (string) $r->delta_minor, 0), bcsub('0', (string) $e->delta_minor, 0), 0) > 0) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            DB::table('ledger_refund_links')->insert([
                'id' => $id, 'user_id' => $ownerId, 'refund_id' => $refundId, 'expense_id' => $expenseId,
                'classification_id' => $classificationId, 'refund_digest' => $r->payload_digest,
                'expense_digest' => $e->payload_digest, 'operation_key' => $operationKey,
                'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
            ]);

            return ['id' => $id, 'replayed' => false];
        });
    }

    /** Called under the cash-flow service's document-then-owner lock scope. */
    public function status(User $owner, string $refundId): string
    {
        $ownerId = (int) $owner->getKey();
        $r = $this->posting($ownerId, $refundId);
        $link = DB::table('ledger_refund_links')->where('user_id', $ownerId)->where('refund_id', $refundId)->first();
        if ($link === null) {
            return 'refund_unallocated';
        }
        $e = $this->posting($ownerId, $link->expense_id);

        return $link->refund_digest === $r->payload_digest && $link->expense_digest === $e->payload_digest
            && $this->eligible($owner, $r, $e, $link->classification_id)
            ? 'accepted_documentary_refund' : 'review_required_posted';
    }

    private function eligible(User $owner, object $r, object $e, string $classificationId): bool
    {
        if ($r->provenance !== 'p2_standalone' || $r->source_kind !== 'refund' || $r->kind !== 'deposit'
            || $e->provenance !== 'p2_standalone' || $e->source_kind !== 'card_payment' || $e->kind !== 'withdrawal'
            || $r->delta_minor <= 0 || $e->delta_minor >= 0 || $r->asset_id !== $e->asset_id
            || $r->currency !== $e->currency || (int) $r->currency_scale !== (int) $e->currency_scale
            || $r->booked_on < $e->booked_on || substr($r->booked_on, 0, 7) !== substr($e->booked_on, 0, 7)
            || DB::table('ledger_postings')->whereIn('reversal_of', [$r->id, $e->id])->exists()) {
            return false;
        }
        $accepted = DB::table('ledger_classification_revisions')->where('user_id', $owner->getKey())
            ->where('posting_id', $e->id)->whereIn('decision_kind', ['manual','accepted_ai'])->orderByDesc('version')->first();
        if ($accepted?->id !== $classificationId || $accepted->economic_kind !== 'expense'
            || $accepted->evidence_digest !== $e->payload_digest || ! (new DocumentaryClassificationBasis())->matches($owner, $e)) {
            return false;
        }
        try {
            $basis = app(LedgerJournal::class)->prepareStatementMovement($owner, $r->canonical_movement_id, $r->operation_key);

            return hash_equals($r->payload_digest, $basis->payloadDigest);
        } catch (ValidationException) {
            return false;
        }
    }

    private function posting(int $ownerId, string $id): object
    {
        return DB::table('ledger_postings')->where('user_id', $ownerId)->where('id', $id)->first()
            ?? throw new ModelNotFoundException();
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['refund' => 'Refund allocation requires review.']);
    }
}
