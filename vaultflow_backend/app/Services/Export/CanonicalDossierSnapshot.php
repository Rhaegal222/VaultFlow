<?php

declare(strict_types=1);

namespace App\Services\Export;

use InvalidArgumentException;

/**
 * Internal, immutable summary projection of an already authorized P3 read.
 * Not an authorization service, persisted export, or public endpoint.
 */
final readonly class CanonicalDossierSnapshot
{
    private function __construct(private array $summary) {}

    /**
     * The expected scope must come from a server-authorized request, not
     * from the read payload or an unverified client. Binding is a consistency
     * check only. No fallback or accounting calculations.
     *
     * @param list<string> $assetIds
     */
    public static function fromAuthorizedRead(array $read, array $assetIds, string $month,
        string $firstMonth, string $lastMonth, int $maxCompleteMonths, string $currency, int $scale): self
    {
        if (! array_is_list($assetIds) || count($assetIds) < 1 || count($assetIds) > 50
            || ! preg_match('/^[A-Z]{3}$/D', $currency) || $scale < 0 || $scale > 18
            || $maxCompleteMonths < 1 || $maxCompleteMonths > 120) {
            self::invalid();
        }
        foreach ($assetIds as $id) {
            if (! is_string($id) || ! preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $id)) {
                self::invalid();
            }
        }
        if (count(array_unique($assetIds)) !== count($assetIds)) {
            self::invalid();
        }
        sort($assetIds, SORT_STRING);
        foreach ([$month, $firstMonth, $lastMonth] as $value) {
            if (! preg_match('/^(?!0000)[0-9]{4}-(0[1-9]|1[0-2])$/D', $value)) {
                self::invalid();
            }
        }
        $windowMonths = ((int) substr($lastMonth, 0, 4) - (int) substr($firstMonth, 0, 4)) * 12
            + (int) substr($lastMonth, 5, 2) - (int) substr($firstMonth, 5, 2) + 1;
        if ($month < $firstMonth || $month > $lastMonth || $windowMonths < 1 || $windowMonths > 120
            || ($read['contract'] ?? null) !== 'p3_financial_dossier_read'
            || ($read['basis'] ?? null) !== 'current_scoped_evidence'
            || ($read['immutable_snapshot'] ?? null) !== false
            || ($read['net_worth_status'] ?? null) !== 'not_supported_by_contract'
            || ! array_key_exists('net_worth', $read) || $read['net_worth'] !== null) {
            self::invalid();
        }
        $actual = self::object($read['selected_month'] ?? null);
        $sample = self::object($read['savings_measurement'] ?? null);
        foreach ([$read, $actual, $sample] as $part) {
            if (($part['contract_version'] ?? null) !== 1
                || ($part['required_asset_ids'] ?? null) !== $assetIds
                || ($part['currency'] ?? null) !== $currency || ($part['scale'] ?? null) !== $scale
                || ($part['scope_is_owner_wide'] ?? null) !== false
                || ($part['posting_authority'] ?? null) !== false) {
                self::invalid();
            }
        }
        $window = $sample['window'] ?? null;
        if (($actual['basis'] ?? null) !== 'current_scoped_month'
            || ! array_key_exists('net_worth', $actual) || $actual['net_worth'] !== null
            || ($actual['month'] ?? null) !== $month
            || ! is_array($window) || ($window['first_month'] ?? null) !== $firstMonth
            || ($window['last_month'] ?? null) !== $lastMonth
            || ($window['max_complete_months'] ?? null) !== $maxCompleteMonths
            || ! is_bool($actual['qualified'] ?? null) || ! array_key_exists('actual', $actual)
            || $actual['qualified'] !== is_array($actual['actual'])
            || (! $actual['qualified'] && $actual['actual'] !== null)) {
            self::invalid();
        }
        $count = $sample['sample_count'] ?? null;
        if (! is_int($count) || $count < 0 || $count > min($maxCompleteMonths, $windowMonths)) {
            self::invalid();
        }
        $measured = self::nullableRatio($sample, 'measured_monthly_savings_minor');
        $weighted = self::nullableRatio($sample, 'weighted_savings_rate_percent');
        if (($count === 0) !== ($measured === null) || ($count === 0 && $weighted !== null)
            || ($measured !== null && $measured['denominator'] !== (string) $count)) {
            self::invalid();
        }
        $estimate = self::nullableMinor($sample, 'declared_estimate_monthly_minor');
        if (! array_key_exists('estimate_basis', $sample)
            || $sample['estimate_basis'] !== ($estimate === null ? null : 'owner_declared_not_measured')) {
            self::invalid();
        }
        $observedAt = $read['observed_at'] ?? null;
        if (! is_string($observedAt) || ! preg_match('/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(?:Z|[+-](?:[01][0-9]|2[0-3]):[0-5][0-9])$/D', $observedAt)) {
            self::invalid();
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $observedAt);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))
            || $parsed->format('Y-m-d\TH:i:sP') !== ($observedAt === str_replace('Z', '+00:00', $observedAt)
                ? $observedAt : str_replace('Z', '+00:00', $observedAt))) {
            self::invalid();
        }
        if ($actual['actual'] !== null) {
            $income = self::minor($actual['actual']['income_minor'] ?? null);
            $rate = self::nullableRatio($actual['actual'], 'savings_rate_percent');
            $positive = $income !== '0' && ! str_starts_with($income, '-');
            if ($positive !== ($rate !== null) || ($rate !== null && $rate['denominator'] !== $income)) {
                self::invalid();
            }
        }
        // Deliberate summary-only allowlist: no names, emails, asset IDs,
        // raw rows, account labels, receipt IDs, digests or blocker strings.
        $values = $actual['actual'];
        $summary = [
            'contract' => 'p5_canonical_dossier_summary',
            'contract_version' => 1,
            'source_contract_version' => 1,
            'observed_at' => $observedAt,
            'scope' => ['account_count' => count($assetIds), 'owner_wide' => false,
                'currency' => $currency, 'scale' => $scale],
            'selected_month' => $month,
            'qualified' => $actual['qualified'],
            'actual' => $values === null ? null : [
                'income_minor' => self::minor($values['income_minor'] ?? null),
                'net_expense_minor' => self::minor($values['net_expense_minor'] ?? null),
                'savings_minor' => self::minor($values['savings_minor'] ?? null),
                'savings_rate_percent' => self::nullableRatio($values, 'savings_rate_percent'),
            ],
            'sample' => ['first_month' => $firstMonth, 'last_month' => $lastMonth,
                'max_complete_months' => $maxCompleteMonths, 'count' => $count,
                'measured_monthly_savings_minor' => $measured, 'weighted_savings_rate_percent' => $weighted,
                'declared_estimate_monthly_minor' => $estimate, 'estimate_basis' => $sample['estimate_basis']],
            'net_worth' => null,
            'net_worth_status' => 'not_supported_by_contract',
            'posting_authority' => false,
        ];

        return new self($summary);
    }

    /** Return a copy-on-write scalar projection; no later data reads. */
    public function toArray(): array
    {
        return $this->summary;
    }

    private static function object(mixed $value): array
    {
        if (! is_array($value) || array_is_list($value)) {
            self::invalid();
        }

        return $value;
    }

    private static function minor(mixed $value): string
    {
        // Defensive output bound, not a financial rounding or range policy.
        if (! is_string($value) || ! preg_match('/^(?:0|-?[1-9][0-9]{0,127})$/D', $value)) {
            self::invalid();
        }

        return $value;
    }

    private static function nullableMinor(array $source, string $key): ?string
    {
        if (! array_key_exists($key, $source)) {
            self::invalid();
        }

        return $source[$key] === null ? null : self::minor($source[$key]);
    }

    private static function nullableRatio(array $source, string $key): ?array
    {
        if (! array_key_exists($key, $source)) {
            self::invalid();
        }
        if ($source[$key] === null) {
            return null;
        }
        $ratio = self::object($source[$key]);
        $numerator = self::minor($ratio['numerator'] ?? null);
        $denominator = self::minor($ratio['denominator'] ?? null);
        if ($denominator === '0' || str_starts_with($denominator, '-')) {
            self::invalid();
        }

        return ['numerator' => $numerator, 'denominator' => $denominator];
    }

    private static function invalid(): never
    {
        throw new InvalidArgumentException('Unsupported canonical dossier summary input.');
    }
}
