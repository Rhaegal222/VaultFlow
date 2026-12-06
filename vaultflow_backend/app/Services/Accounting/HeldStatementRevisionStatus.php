<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Current hold status and prior posting references, never an activation or replacement command. */
final class HeldStatementRevisionStatus
{
    public function inspect(User $owner, string $assetId, string $importId): array
    {
        if (! Str::isUuid($importId) || strtolower($importId) !== $importId) {
            $this->fail();
        }

        return app(FinancialAnalyticsService::class)->withScope($owner, [$assetId], function () use ($owner, $assetId, $importId): array {
            $projection = (new CanonicalStatementMovements())->forOwner($owner, $assetId);
            $import = $projection['imports'][$importId] ?? null;
            if ($import === null || $import['asset_id'] !== $assetId || ! $import['requires_revision_review']
                || ! in_array($importId, $projection['unresolved_import_ids'], true)) {
                $this->fail();
            }
            $review = (new StatementRevisionReview())->status($owner, $importId);
            $previous = $review['previous_import_id'] ?? null;
            $postings = [];
            if ($previous !== null) {
                // Receipt is historical; only enumerate immutable previous-batch posting references.
                // Never infer equivalence, retire rows, or treat a corrected posting as activation.
                $postings = DB::table('ledger_posting_sources as s')
                    ->join('statement_import_rows as r', 'r.id', '=', 's.source_row_id')
                    ->join('ledger_postings as p', function ($join): void {
                        $join->on('p.id', '=', 's.posting_id')->on('p.user_id', '=', 's.user_id');
                    })
                    ->where('s.user_id', $owner->getKey())->where('r.statement_import_id', $previous)
                    ->distinct()->orderBy('s.posting_id')->limit(10001)->pluck('s.posting_id')->all();
                if (count($postings) > 10000) {
                    $this->fail();
                }
            }

            return [
                'contract_version' => 1,
                'status' => $review['status'] === 'revision_review_recorded'
                    ? 'awaiting_authoritative_activation' : 'awaiting_revision_review',
                'asset_id' => $assetId, 'current_import_id' => $importId,
                'review_id' => $review['id'] ?? null, 'previous_import_id' => $previous,
                'previous_batch_posting_ids' => $postings,
                'previous_batch_posting_scope_known' => $previous !== null,
                'identity_promoted' => false, 'posting_authority' => false, 'replacement_authority' => false,
            ];
        });
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'A current held statement revision in the requested account is required.']);
    }
}
