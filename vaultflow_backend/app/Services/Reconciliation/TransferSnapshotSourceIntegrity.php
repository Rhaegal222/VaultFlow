<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use Illuminate\Support\Collection;

/** Compare captured source membership against immutable historical import rows. */
final class TransferSnapshotSourceIntegrity
{
    private const LIMIT = 10000;
    // Bound repeated validation across all decisions in one inventory.
    private int $remaining = 100000;

    public function __construct(private readonly Collection $rows, private readonly Collection $batches) {}

    public function matches(array $payload): bool
    {
        $scope = $payload['scope'] ?? null;
        $imports = $payload['imports'] ?? null;
        if (! is_array($scope) || ! is_array($imports) || count($scope) > self::LIMIT || count($imports) > self::LIMIT) {
            return false;
        }
        $this->remaining -= count($scope) + count($imports);
        if ($this->remaining < 0) {
            return false;
        }
        foreach ($imports as $id => $import) {
            $batch = $this->batches->get($id);
            if ($batch === null || ! is_array($import)
                || ($import['asset_id'] ?? null) !== $batch->asset_id
                || ($import['document_extraction_id'] ?? null) !== $batch->document_extraction_id
                || ($import['period_start'] ?? null) !== $batch->period_start
                || ($import['period_end'] ?? null) !== $batch->period_end
                || ($import['status'] ?? null) !== $batch->status) {
                return false;
            }
        }
        $seen = [];
        foreach ($scope as $root => $leg) {
            if (! is_array($leg) || ! is_array($leg['source_ids'] ?? null)
                || ! array_is_list($leg['source_ids']) || ! is_array($leg['source_ciphertext_hashes'] ?? null)
                || count($leg['source_ids']) > self::LIMIT
                || count($leg['source_ids']) !== count($leg['source_ciphertext_hashes'])
                || ! in_array($root, $leg['source_ids'], true)) {
                return false;
            }
            $this->remaining -= count($leg['source_ids']);
            if ($this->remaining < 0) {
                return false;
            }
            foreach ($leg['source_ids'] as $id) {
                if (! is_string($id) || isset($seen[$id])) {
                    return false;
                }
                $row = $this->rows->get($id);
                $batch = $row === null ? null : $this->batches->get($row->statement_import_id);
                $hash = $leg['source_ciphertext_hashes'][$id] ?? null;
                if ($batch === null || ! isset($imports[$batch->id])
                    || ! is_string($hash) || ! is_string($row->encrypted_evidence)
                    || ! hash_equals($hash, hash('sha256', $row->encrypted_evidence))
                    || ($leg['account_id'] ?? null) !== $batch->asset_id
                    || ($leg['currency'] ?? null) !== $batch->currency
                    || ($leg['currency_scale'] ?? null) !== (int) $batch->currency_scale
                    || ($leg['booking_date'] ?? null) !== $row->booking_date
                    || ($leg['amount_minor'] ?? null) !== (int) $row->amount_minor) {
                    return false;
                }
                $seen[$id] = true;
            }
        }
        // Canonical projection covers every row of each captured import,
        // including aliases; empty imports legitimately contribute zero rows.
        $counts = [];
        foreach ($seen as $id => $_) {
            $batchId = $this->rows->get($id)->statement_import_id;
            $counts[$batchId] = ($counts[$batchId] ?? 0) + 1;
        }
        foreach ($imports as $id => $_) {
            if (($counts[$id] ?? 0) !== (int) $this->batches->get($id)->row_count) {
                return false;
            }
        }
        return true;
    }
}
