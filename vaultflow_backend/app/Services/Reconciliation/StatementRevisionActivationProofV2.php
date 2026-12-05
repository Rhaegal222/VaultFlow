<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use InvalidArgumentException;

/** Canonical syntax and digest only. Never validates ownership or grants activation. */
final class StatementRevisionActivationProofV2
{
    private const LIMIT = 10000;

    public static function dispositions(array $rows): array
    {
        if (! array_is_list($rows) || count($rows) > self::LIMIT) {
            self::fail();
        }
        $normalized = [];
        foreach ($rows as $row) {
            if (! self::shape($row, ['row_id', 'code', 'reason', 'proof'])
                || ! self::uuid($row['row_id']) || isset($normalized[$row['row_id']])
                || ! in_array($row['code'], ['new_event', 'non_posting_evidence', 'retired_unconsumed', 'corrected_consumed'], true)
                || ! is_string($row['reason']) || strlen($row['reason']) > 4000
                || trim($row['reason']) === '' || ($length = preg_match_all('/./us', $row['reason'])) === false
                || $length > 1000) {
                self::fail();
            }
            $proof = $row['proof'];
            if ($row['code'] === 'corrected_consumed') {
                $fields = ['source_row_id', 'canonical_row_id', 'original_posting_id', 'correction_id'];
                if (! self::shape($proof, $fields) || $proof['source_row_id'] !== $row['row_id']
                    || $proof['original_posting_id'] === $proof['correction_id']) {
                    self::fail();
                }
                $ordered = [];
                foreach ($fields as $field) {
                    if (! self::uuid($proof[$field])) {
                        self::fail();
                    }
                    $ordered[$field] = $proof[$field];
                }
                $proof = $ordered;
            } elseif ($proof !== null) {
                self::fail();
            }
            $normalized[$row['row_id']] = [
                'row_id' => $row['row_id'], 'code' => $row['code'], 'reason' => trim($row['reason']), 'proof' => $proof,
            ];
        }
        ksort($normalized, SORT_STRING);
        $result = array_values($normalized);
        if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > 4000000) {
            self::fail();
        }

        return $result;
    }

    /**
     * Hashes only fully covered correction facts from a verified internal reader.
     * An empty list means no returned correction facts, not absence of consumption.
     * A matching hash is never ownership, eligibility, or completeness evidence.
     */
    public static function digest(int $ownerId, string $assetId, string $importId, string $extractionId,
        int $revision, string $reviewId, string $graphFingerprint, string $scopeDigest,
        string $accountingStateDigestV1, ?array $facts): string
    {
        if ($ownerId < 1 || $revision < 1 || $facts === null || ! array_is_list($facts) || count($facts) > self::LIMIT) {
            self::fail();
        }
        foreach ([$assetId, $importId, $extractionId, $reviewId] as $id) {
            if (! self::uuid($id)) {
                self::fail();
            }
        }
        foreach ([$graphFingerprint, $scopeDigest, $accountingStateDigestV1] as $digest) {
            if (! preg_match('/^[0-9a-f]{64}$/D', $digest)) {
                self::fail();
            }
        }
        $fields = ['original_posting_id', 'correction_id', 'basis', 'inverse_verified', 'source_membership',
            'source_count', 'covered_source_count', 'disposition_authority'];
        $ordered = $corrections = [];
        $totalSources = 0;
        foreach ($facts as $fact) {
            if (! self::shape($fact, $fields) || ! self::uuid($fact['original_posting_id']) || ! self::uuid($fact['correction_id'])
                || $fact['original_posting_id'] === $fact['correction_id']
                || isset($ordered[$fact['original_posting_id']]) || isset($corrections[$fact['correction_id']])
                || ! in_array($fact['basis'], ['source_invalidated', 'transfer_reversed'], true)
                || $fact['inverse_verified'] !== true || $fact['disposition_authority'] !== false
                || $fact['source_membership'] !== 'all_posting_sources_in_scope'
                || ! is_int($fact['source_count']) || $fact['source_count'] < 1 || $fact['source_count'] > self::LIMIT
                || $fact['covered_source_count'] !== $fact['source_count']) {
                self::fail();
            }
            $totalSources += $fact['source_count'];
            if ($totalSources > self::LIMIT) {
                self::fail();
            }
            $entry = [];
            foreach ($fields as $field) {
                $entry[$field] = $fact[$field];
            }
            $ordered[$fact['original_posting_id']] = $entry;
            $corrections[$fact['correction_id']] = true;
        }
        ksort($ordered, SORT_STRING);

        return hash('sha256', json_encode([2, 'held_revision_correction_proof', $ownerId, $assetId, $importId,
            $extractionId, $revision, $reviewId, $graphFingerprint, $scopeDigest, $accountingStateDigestV1,
            array_values($ordered)], JSON_THROW_ON_ERROR));
    }

    /** Cross-check requested correction pairs against complete returned facts.
     * Not a substitute for P3's exact row/reservation and alias validation.
     * Facts for other affected rows may legitimately remain unreferenced.
     */
    public static function assertReferencedPairs(array $dispositions, array $facts): void
    {
        $byOriginal = [];
        foreach ($facts as $fact) {
            if (! is_array($fact) || ! self::uuid($fact['original_posting_id'] ?? null)
                || ! self::uuid($fact['correction_id'] ?? null)
                || ! is_int($fact['source_count'] ?? null) || $fact['source_count'] < 1
                || isset($byOriginal[$fact['original_posting_id']])) {
                self::fail();
            }
            $byOriginal[$fact['original_posting_id']] = $fact;
        }
        $counts = [];
        foreach (self::dispositions($dispositions) as $row) {
            if ($row['code'] !== 'corrected_consumed') {
                continue;
            }
            $proof = $row['proof'];
            $original = $proof['original_posting_id'];
            $fact = $byOriginal[$original] ?? null;
            $counts[$original] = ($counts[$original] ?? 0) + 1;
            if ($fact === null || $fact['correction_id'] !== $proof['correction_id']
                || $counts[$original] > $fact['source_count']) {
                self::fail();
            }
        }
    }

    private static function shape(mixed $value, array $fields): bool
    {
        if (! is_array($value) || count($value) !== count($fields)) {
            return false;
        }
        foreach ($fields as $field) {
            if (! array_key_exists($field, $value)) {
                return false;
            }
        }

        return true;
    }

    private static function uuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $value) === 1;
    }

    private static function fail(): never
    {
        throw new InvalidArgumentException('Invalid or incomplete revision activation proof v2 syntax.');
    }
}
