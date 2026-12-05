<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Current linked evidence only; not a historical snapshot or ledger completeness. */
final class CurrentStatementCoverage
{
    public function __construct(private StatementCoverageService $kernel = new StatementCoverageService()) {}

    public function forAccount(User $owner, string $assetId, DateRange $range): array
    {
        if (! Str::isUuid($assetId)) {
            throw ValidationException::withMessages(['asset_id' => 'Invalid account identifier.']);
        }
        // PostgreSQL uuid equality is case-insensitive, but the canonical
        // projection contains lowercase UUID strings. Normalize before both reads.
        $assetId = strtolower($assetId);
        Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();

        $projection = (new CanonicalStatementMovements())->forOwner($owner, $assetId);
        return $this->fromProjection($projection, $assetId, $range);
    }

    /** Internal helper: projection has already been owner-authorized. */
    public function fromProjection(array $projection, string $assetId, DateRange $range): array
    {
        $unresolved = array_fill_keys($projection['unresolved_import_ids'], true);
        $sources = $staged = $review = $resolved = [];
        $sourceIds = [];
        foreach ($projection['imports'] as $id => $batch) {
            if ($batch['asset_id'] !== $assetId || $batch['period_start'] > $range->end || $batch['period_end'] < $range->start) {
                continue;
            }
            $sourceIds[] = $batch['document_extraction_id'];
            $interval = new DateRange($batch['period_start'], $batch['period_end']);
            $sources[] = $interval;
            if (isset($unresolved[$id])) {
                $review[] = $interval;
                continue;
            }
            $resolved[] = $interval;
            if ($batch['status'] === 'staged') {
                $staged[] = $interval;
            }
        }

        return [
            'basis' => 'current_linked_evidence',
            'requested' => $range,
            'source_revision_ids' => $sourceIds,
            'source' => $this->kernel->calculate($range, $sources),
            'staged' => $this->kernel->calculate($range, $staged),
            'resolved_evidence' => $this->kernel->calculate($range, $resolved),
            'review_required' => $this->kernel->calculate($range, $review),
            'posted' => null,
        ];
    }
}
