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
    private const MAX_NODES = 500000;

    private const MAX_DEPTH = 16;

    private const MAX_JSON_BYTES = 8 * 1024 * 1024;

    private const MAX_SCALAR_BYTES = 1024;

    private function __construct(
        private CanonicalDossierSnapshot $summary,
        private array $evidence,
        private string $digest,
    ) {}

    /** @param list<string> $assetIds */
    public static function fromAuthorizedRead(array $read, array $assetIds, string $month,
        string $firstMonth, string $lastMonth, int $maxCompleteMonths, string $currency, int $scale): self
    {
        // Budget the already-materialized producer payload before building any
        // projected account/coverage arrays. Unknown fields also consume this
        // defensive input budget; they are still omitted from the snapshot.
        self::assertBudget($read);
        $summary = CanonicalDossierSnapshot::fromAuthorizedRead(
            $read, $assetIds, $month, $firstMonth, $lastMonth, $maxCompleteMonths, $currency, $scale
        );
        sort($assetIds, SORT_STRING);
        $selected = $read['selected_month'];
        $period = self::period($month);
        if (self::fields($selected['period'] ?? null, ['start', 'end']) !== $period) {
            self::invalid();
        }
        $selectedAccounts = self::accounts($selected['accounts'] ?? null, $assetIds, $period, $selected['qualified']);
        $selectedBlockers = self::strings($selected['blockers'] ?? null, 1024);
        if ($selected['qualified'] !== ($selectedBlockers === [])) {
            self::invalid();
        }
        $measurement = $read['savings_measurement'];
        $sample = self::items($measurement['sample'] ?? null, $maxCompleteMonths);
        $excluded = self::items($measurement['excluded'] ?? null, 120);
        if (count($sample) !== $measurement['sample_count']) {
            self::invalid();
        }
        $seen = [];
        $sampleRows = $excludedRows = [];
        $lastSampleMonth = null;
        foreach ($sample as $row) {
            $m = self::month($row['month'] ?? null, $firstMonth, $lastMonth, $seen);
            // P3 v1 emits latest eligible months first; do not silently sort
            // or replace the producer's selected sample.
            if ($lastSampleMonth !== null && $m >= $lastSampleMonth) {
                self::invalid();
            }
            $lastSampleMonth = $m;
            $values = self::actual($row['actual'] ?? null);
            $accounts = self::accounts($row['accounts'] ?? null, $assetIds, self::period($m), true);
            if ($m === $month && (! $selected['qualified'] || $values !== $summary->toArray()['actual']
                || $accounts !== $selectedAccounts)) {
                self::invalid();
            }
            $sampleRows[] = ['month' => $m, 'actual' => $values, 'accounts' => $accounts];
        }
        $lastExcludedMonth = null;
        foreach ($excluded as $row) {
            $m = self::month($row['month'] ?? null, $firstMonth, $lastMonth, $seen);
            if ($lastExcludedMonth !== null && $m >= $lastExcludedMonth) {
                self::invalid();
            }
            $lastExcludedMonth = $m;
            $blockers = self::strings($row['blockers'] ?? null, 1024);
            $limited = $blockers === ['sample_limit'];
            if ($blockers === [] || ($m === $month && $blockers !== ($selected['qualified'] ? ['sample_limit'] : $selectedBlockers))
                || (in_array('sample_limit', $blockers, true) && ! $limited)
                || ($limited && (count($sample) !== $maxCompleteMonths
                    || $lastSampleMonth === null || $m >= $lastSampleMonth))) {
                self::invalid();
            }
            $excludedRows[] = ['month' => $m, 'blockers' => $blockers];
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
            $observation = self::fields($row, ['asset_id', 'denominations', 'legacy_evidence', 'basis',
                'complete_external_totals', 'posting_authority']);
            $observation['denominations'] = self::denominations($observation['denominations']);
            $legacy = self::fields($observation['legacy_evidence'], ['counts', 'included_in_postings', 'coverage_known']);
            if ($legacy['included_in_postings'] !== false || $legacy['coverage_known'] !== false) {
                self::invalid();
            }
            $legacy['counts'] = self::fields($legacy['counts'], ['unresolved_transfer', 'legacy_transfer_flag',
                'unqualified_money', 'other', 'external_candidate']);
            foreach ($legacy['counts'] as $count) {
                self::countValue($count);
            }
            $observation['legacy_evidence'] = $legacy;
            if ($selected['qualified']) {
                foreach ($observation['denominations'] as $group) {
                    if ($group['currency'] !== $currency || $group['scale'] !== $scale) {
                        self::invalid();
                    }
                }
            }
            $observations[] = $observation;
        }
        if (array_column($observations, 'asset_id') !== $assetIds) {
            self::invalid();
        }
        $evidence = [
            'contract' => 'p5_canonical_dossier_evidence',
            'contract_version' => 1,
            'required_asset_ids' => $assetIds,
            'summary' => $summary->toArray(),
            'selected_month' => ['period' => $period, 'accounts' => $selectedAccounts, 'blockers' => $selectedBlockers],
            'sample' => $sampleRows,
            'excluded' => $excludedRows,
            'observations' => $observations,
        ];
        // The output adds wrapper fields and a summary; budget it separately
        // before sorting, detaching aliases or allocating the full JSON string.
        self::assertBudget($evidence);
        $copy = self::copy($evidence);
        $encoded = json_encode($copy, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        if (strlen($encoded) > self::MAX_JSON_BYTES) {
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

    private static function accounts(mixed $rows, array $ids, array $period, bool $qualified): array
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
                $account['coverage'][$kind] = self::coverage($coverage, $period);
            }
            $id = $account['attestation_id'];
            $digest = $account['attestation_digest'];
            $validity = $account['attestation_current'];
            if (($id === null) !== ($digest === null)
                || ($id !== null && (! is_string($id) || ! preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $id)
                    || ! is_string($digest) || ! preg_match('/^[a-f0-9]{64}$/D', $digest)))
                || ($id === null ? $validity !== 'unknown' : ! in_array($validity, ['current', 'review_required'], true))) {
                self::invalid();
            }
            $account['blockers'] = self::strings($account['blockers'], 1024);
            if ($account['observed_accepted_subtotal'] !== null) {
                $subtotal = self::fields($account['observed_accepted_subtotal'], ['income_minor', 'expense_minor']);
                $account['observed_accepted_subtotal'] = ['income_minor' => self::minor($subtotal['income_minor']),
                    'expense_minor' => self::minor($subtotal['expense_minor'])];
            }
            $posted = $account['coverage']['posted'];
            if (($posted !== null && ($validity !== 'current' || $posted['status'] !== 'complete'))
                || ($qualified && ($validity !== 'current' || $posted === null || $account['blockers'] !== []
                    || $account['coverage']['resolved_evidence']['status'] !== 'complete'
                    || $account['coverage']['review_required']['status'] !== 'unobserved'))) {
                self::invalid();
            }
            $result[] = $account;
        }
        if (array_column($result, 'asset_id') !== $ids) {
            self::invalid();
        }

        return $result;
    }

    private static function period(string $month): array
    {
        $start = $month.'-01';
        $date = new \DateTimeImmutable($start, new \DateTimeZone('UTC'));

        return ['start' => $start, 'end' => $date->format('Y-m-t')];
    }

    private static function coverage(mixed $value, array $period): array
    {
        $coverage = self::fields($value, ['covered', 'missing', 'status']);
        $days = [];
        foreach (['covered', 'missing'] as $key) {
            $ranges = [];
            $last = null;
            foreach (self::items($coverage[$key], 31) as $row) {
                $range = self::fields($row, ['start', 'end']);
                foreach ($range as $date) {
                    if (! is_string($date) || ! preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)
                        || $date < $period['start'] || $date > $period['end']) {
                        self::invalid();
                    }
                }
                if ($range['start'] > $range['end'] || ($last !== null && $range['start'] <= $last)) {
                    self::invalid();
                }
                $last = $range['end'];
                // Within a validated calendar month, day numbers are bounded 1..31.
                for ($day = (int) substr($range['start'], -2); $day <= (int) substr($range['end'], -2); $day++) {
                    if (isset($days[$day])) {
                        self::invalid();
                    }
                    $days[$day] = true;
                }
                $ranges[] = $range;
            }
            $coverage[$key] = $ranges;
        }
        $status = $coverage['covered'] === [] ? 'unobserved' : ($coverage['missing'] === [] ? 'complete' : 'partial');
        if (count($days) !== (int) substr($period['end'], -2) || $coverage['status'] !== $status) {
            self::invalid();
        }

        return $coverage;
    }

    private static function actual(mixed $value): array
    {
        $actual = self::fields($value, ['income_minor', 'net_expense_minor', 'savings_minor', 'savings_rate_percent']);
        foreach (['income_minor', 'net_expense_minor', 'savings_minor'] as $key) {
            $actual[$key] = self::minor($actual[$key]);
        }
        $income = $actual['income_minor'];
        $positive = $income !== '0' && ! str_starts_with($income, '-');
        if ($positive !== ($actual['savings_rate_percent'] !== null)) {
            self::invalid();
        }
        if ($positive) {
            $rate = self::fields($actual['savings_rate_percent'], ['numerator', 'denominator']);
            $rate['numerator'] = self::minor($rate['numerator']);
            if ($rate['denominator'] !== $income) {
                self::invalid();
            }
            $actual['savings_rate_percent'] = $rate;
        }

        return $actual;
    }

    private static function denominations(mixed $rows): array
    {
        $result = [];
        $seen = [];
        foreach (self::items($rows, 256) as $row) {
            $group = self::fields($row, ['currency', 'scale', 'buckets']);
            if (! is_string($group['currency']) || ! preg_match('/^[A-Z]{3}$/D', $group['currency'])
                || ! is_int($group['scale']) || $group['scale'] < 0 || $group['scale'] > 18
                || ! is_array($group['buckets']) || array_is_list($group['buckets']) || count($group['buckets']) > 64) {
                self::invalid();
            }
            $key = $group['currency'].':'.$group['scale'];
            if (isset($seen[$key])) {
                self::invalid();
            }
            $seen[$key] = true;
            $buckets = [];
            foreach ($group['buckets'] as $kind => $value) {
                if (! is_string($kind) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $kind)) {
                    self::invalid();
                }
                $bucket = self::fields($value, ['count', 'credits_minor', 'debits_minor', 'net_minor']);
                self::countValue($bucket['count']);
                if ($bucket['count'] === 0) {
                    self::invalid();
                }
                foreach (['credits_minor', 'debits_minor', 'net_minor'] as $field) {
                    $bucket[$field] = self::minor($bucket[$field]);
                    if ($field !== 'net_minor' && str_starts_with($bucket[$field], '-')) {
                        self::invalid();
                    }
                }
                $buckets[$kind] = $bucket;
            }
            $group['buckets'] = $buckets;
            $result[] = $group;
        }

        return $result;
    }

    private static function countValue(mixed $value): void
    {
        if (! is_int($value) || $value < 0) {
            self::invalid();
        }
    }

    private static function minor(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^(?:0|-?[1-9][0-9]{0,127})$/D', $value)) {
            self::invalid();
        }

        return $value;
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

    private static function assertBudget(array $value): void
    {
        $nodes = 0;
        $bytes = 0;
        self::measure($value, 0, $nodes, $bytes);
    }

    /**
     * Count exact compact JSON bytes without allocating an encoded aggregate,
     * sorting maps or cloning arrays. Only bounded scalars are encoded.
     * Repeated aliases count per occurrence; cycles hit the depth bound.
     */
    private static function measure(mixed $value, int $depth, int &$nodes, int &$bytes): void
    {
        if (++$nodes > self::MAX_NODES || $depth > self::MAX_DEPTH) {
            self::invalid();
        }
        if (is_array($value)) {
            $count = count($value);
            if ($count > self::MAX_NODES - $nodes) {
                self::invalid();
            }
            self::charge(2 + max(0, $count - 1), $bytes);
            $list = array_is_list($value);
            foreach ($value as $key => $item) {
                if (! $list) {
                    self::charge(self::scalarJsonBytes((string) $key) + 1, $bytes);
                }
                self::measure($item, $depth + 1, $nodes, $bytes);
            }

            return;
        }
        self::charge(self::scalarJsonBytes($value), $bytes);
    }

    private static function scalarJsonBytes(mixed $value): int
    {
        if (is_string($value)) {
            if (strlen($value) > self::MAX_SCALAR_BYTES) {
                self::invalid();
            }
        } elseif ($value !== null && ! is_int($value) && ! is_bool($value)) {
            self::invalid();
        }
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            self::invalid();
        }

        return strlen($encoded);
    }

    private static function charge(int $amount, int &$bytes): void
    {
        if ($amount > self::MAX_JSON_BYTES - $bytes) {
            self::invalid();
        }
        $bytes += $amount;
    }

    /** Rebuild only a previously measured, allowlisted structure. */
    private static function copy(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $result = [];
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }
        foreach ($value as $key => $item) {
            $result[$key] = self::copy($item);
        }

        return $result;
    }

    private static function invalid(): never
    {
        throw new InvalidArgumentException('Unsupported canonical dossier evidence input.');
    }
}
