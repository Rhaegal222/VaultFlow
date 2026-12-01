<?php

declare(strict_types=1);

namespace App\Services\Export;

use InvalidArgumentException;

/**
 * Internal evidence only. Never pass this object or its evidence to a renderer.
 * The caller must obtain the read directly under verified owner scope.
 * Content identity is not authentication, freshness or persistence authority.
 */
final readonly class CanonicalDossierEvidence
{
    private function __construct(
        private CanonicalDossierSnapshot $summary,
        private array $evidence,
        private string $digest,
    ) {}

    /** @param list<string> $assetIds */
    public static function fromAuthorizedRead(array $read, array $assetIds, string $month,
        string $firstMonth, string $lastMonth, int $maxCompleteMonths, string $currency, int $scale): self
    {
        $summary = CanonicalDossierSnapshot::fromAuthorizedRead(
            $read, $assetIds, $month, $firstMonth, $lastMonth, $maxCompleteMonths, $currency, $scale
        );
        sort($assetIds, SORT_STRING);
        $selected = $read['selected_month'];
        $measurement = $read['savings_measurement'];
        $sample = self::items($measurement['sample'] ?? null, $maxCompleteMonths);
        $excluded = self::items($measurement['excluded'] ?? null, 120);
        if (count($sample) !== $measurement['sample_count']) {
            self::invalid();
        }
        $seen = [];
        $sampleRows = $excludedRows = [];
        foreach ($sample as $row) {
            $m = self::month($row['month'] ?? null, $firstMonth, $lastMonth, $seen);
            $sampleRows[] = ['month' => $m, 'actual' => self::fields($row['actual'] ?? null,
                ['income_minor', 'net_expense_minor', 'savings_minor', 'savings_rate_percent']),
                'accounts' => self::accounts($row['accounts'] ?? null, $assetIds)];
        }
        foreach ($excluded as $row) {
            $m = self::month($row['month'] ?? null, $firstMonth, $lastMonth, $seen);
            $excludedRows[] = ['month' => $m, 'blockers' => self::strings($row['blockers'] ?? null, 1024)];
        }
        $windowMonths = ((int) substr($lastMonth, 0, 4) - (int) substr($firstMonth, 0, 4)) * 12
            + (int) substr($lastMonth, 5, 2) - (int) substr($firstMonth, 5, 2) + 1;
        if (count($seen) !== $windowMonths) {
            self::invalid();
        }
        $observations = [];
        foreach (self::items($read['selected_month_observations'] ?? null, 50) as $row) {
            if ((! array_key_exists('complete_external_totals', $row) || $row['complete_external_totals'] !== null)
                || ($row['posting_authority'] ?? null) !== false
                || ($row['basis'] ?? null) !== 'current_canonical_observation') {
                self::invalid();
            }
            $observations[] = self::fields($row, ['asset_id', 'denominations', 'legacy_evidence', 'basis',
                'complete_external_totals', 'posting_authority']);
        }
        if (array_column($observations, 'asset_id') !== $assetIds) {
            self::invalid();
        }
        $evidence = [
            'contract' => 'p5_canonical_dossier_evidence',
            'contract_version' => 1,
            'required_asset_ids' => $assetIds,
            'summary' => $summary->toArray(),
            'selected_month' => ['period' => self::fields($selected['period'] ?? null, ['start', 'end']),
                'accounts' => self::accounts($selected['accounts'] ?? null, $assetIds),
                'blockers' => self::strings($selected['blockers'] ?? null, 1024)],
            'sample' => $sampleRows,
            'excluded' => $excludedRows,
            'observations' => $observations,
        ];
        // Rebuild every scalar/array to detach even PHP reference aliases.
        // Bound before encoding; no arbitrary objects, floats or raw top-level input.
        $nodes = 0;
        $bytes = 0;
        $copy = self::copy($evidence, 0, $nodes, $bytes);
        $encoded = json_encode($copy, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        if (strlen($encoded) > 8 * 1024 * 1024) {
            self::invalid();
        }

        return new self($summary, $copy, hash('sha256', "p5-dossier-evidence-v1\0".$encoded));
    }

    public function summary(): CanonicalDossierSnapshot
    {
        return $this->summary;
    }

    /** Restricted runtime data; not a public serialization contract. */
    public function internalEvidence(): array
    {
        return $this->evidence;
    }

    /** Sensitive content fingerprint; not an authorization or signature. */
    public function contentDigest(): string
    {
        return $this->digest;
    }

    private static function accounts(mixed $rows, array $ids): array
    {
        $result = [];
        foreach (self::items($rows, 50) as $row) {
            $account = self::fields($row, ['asset_id', 'coverage', 'attestation_id', 'attestation_digest',
                'attestation_current', 'observed_accepted_subtotal', 'blockers']);
            $account['coverage'] = self::fields($account['coverage'], ['source', 'resolved_evidence', 'review_required', 'posted']);
            foreach ($account['coverage'] as $kind => $coverage) {
                if ($kind === 'posted' && $coverage === null) {
                    continue;
                }
                $account['coverage'][$kind] = self::fields($coverage, ['covered', 'missing', 'status']);
            }
            if (($account['attestation_id'] !== null && ! is_string($account['attestation_id']))
                || ($account['attestation_digest'] !== null && (! is_string($account['attestation_digest'])
                    || ! preg_match('/^[a-f0-9]{64}$/D', $account['attestation_digest'])))
                || ! is_string($account['attestation_current'])) {
                self::invalid();
            }
            $account['blockers'] = self::strings($account['blockers'], 1024);
            $result[] = $account;
        }
        if (array_column($result, 'asset_id') !== $ids) {
            self::invalid();
        }

        return $result;
    }

    private static function month(mixed $value, string $first, string $last, array &$seen): string
    {
        if (! is_string($value) || ! preg_match('/^(?!0000)[0-9]{4}-(0[1-9]|1[0-2])$/D', $value)
            || $value < $first || $value > $last || isset($seen[$value])) {
            self::invalid();
        }
        $seen[$value] = true;

        return $value;
    }

    private static function fields(mixed $row, array $keys): array
    {
        if (! is_array($row) || array_is_list($row)) {
            self::invalid();
        }
        $result = [];
        foreach ($keys as $key) {
            if (! array_key_exists($key, $row)) {
                self::invalid();
            }
            $result[$key] = $row[$key];
        }

        return $result;
    }

    private static function items(mixed $rows, int $limit): array
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > $limit) {
            self::invalid();
        }
        foreach ($rows as $row) {
            if (! is_array($row) || array_is_list($row)) {
                self::invalid();
            }
        }

        return $rows;
    }

    private static function strings(mixed $rows, int $limit): array
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > $limit) {
            self::invalid();
        }
        foreach ($rows as $row) {
            if (! is_string($row) || strlen($row) > 256) {
                self::invalid();
            }
        }

        return $rows;
    }

    private static function copy(mixed $value, int $depth, int &$nodes, int &$bytes): mixed
    {
        if (++$nodes > 500000 || $depth > 16) {
            self::invalid();
        }
        if (is_array($value)) {
            $result = [];
            if (! array_is_list($value)) {
                ksort($value, SORT_STRING);
            }
            foreach ($value as $key => $item) {
                $bytes += strlen((string) $key);
                if ($bytes > 8 * 1024 * 1024) {
                    self::invalid();
                }
                $result[$key] = self::copy($item, $depth + 1, $nodes, $bytes);
            }

            return $result;
        }
        if (is_string($value)) {
            $bytes += strlen($value);
            if (strlen($value) > 1024 || $bytes > 8 * 1024 * 1024 || ! preg_match('//u', $value)) {
                self::invalid();
            }
        } elseif ($value !== null && ! is_int($value) && ! is_bool($value)) {
            self::invalid();
        }

        return $value;
    }

    private static function invalid(): never
    {
        throw new InvalidArgumentException('Unsupported canonical dossier evidence input.');
    }
}
