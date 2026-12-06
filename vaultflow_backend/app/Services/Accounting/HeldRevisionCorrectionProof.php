<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Matches a direct correction reservation only. Not a disposition validator. */
final class HeldRevisionCorrectionProof
{
    public function assertDirectMatch(string $rowId, array $proof, array $evidence): void
    {
        $keys = array_keys($proof);
        sort($keys, SORT_STRING);
        if ($keys !== ['canonical_row_id', 'correction_id', 'original_posting_id', 'source_row_id']
            || ($proof['source_row_id'] ?? null) !== $rowId
            || ($evidence['disposition_authority'] ?? null) !== false
            || ! is_array($evidence['consumed_sources'] ?? null)
            || ! is_array($evidence['correction_evidence'] ?? null)) {
            $this->fail();
        }
        foreach ($proof as $id) {
            if (! is_string($id) || ! Str::isUuid($id) || strtolower($id) !== $id) {
                $this->fail();
            }
        }
        if ($proof['original_posting_id'] === $proof['correction_id']) {
            $this->fail();
        }
        $matches = array_values(array_filter($evidence['consumed_sources'],
            static fn (array $source): bool => ($source['source_row_id'] ?? null) === $rowId));
        if (count($matches) !== 1) {
            $this->fail();
        }
        foreach ($proof as $field => $id) {
            if (($matches[0][$field] ?? null) !== $id) {
                $this->fail();
            }
        }
        $facts = array_values(array_filter($evidence['correction_evidence'],
            static fn (array $fact): bool => ($fact['original_posting_id'] ?? null) === $proof['original_posting_id']));
        if (count($facts) !== 1) {
            $this->fail();
        }
        $fact = $facts[0];
        if (($fact['correction_id'] ?? null) !== $proof['correction_id']
            || ($fact['inverse_verified'] ?? null) !== true
            || ($fact['source_membership'] ?? null) !== 'all_posting_sources_in_scope'
            || ($fact['disposition_authority'] ?? null) !== false
            || ! is_int($fact['source_count'] ?? null) || $fact['source_count'] < 1
            || ($fact['covered_source_count'] ?? null) !== $fact['source_count']
            || ! in_array($fact['basis'] ?? null, ['source_invalidated', 'transfer_reversed'], true)) {
            $this->fail();
        }
        // This only establishes direct reservation equality and inverse
        // evidence; the actual retired partition and complete alias/graph
        // eligibility must be authenticated separately by the future validator.
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'Exact direct historical correction evidence required.']);
    }
}
