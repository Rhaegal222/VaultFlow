<?php

declare(strict_types=1);

namespace App\Services\Export;

/**
 * Format-neutral, summary-only input for future dossier renderers.
 * Not an export authorization, public serialization or retention policy.
 * No renderer receives the internal evidence, producer or database handle.
 */
final readonly class CanonicalDossierRenderInput
{
    private function __construct(private array $data) {}

    public static function fromSnapshot(CanonicalDossierSnapshot $snapshot): self
    {
        $summary = $snapshot->toArray();
        $actual = $summary['actual'];
        $sample = $summary['sample'];
        $scope = $summary['scope'];

        return new self([
            'contract' => 'p5_canonical_dossier_render_input',
            'contract_version' => 1,
            'observed_at' => $summary['observed_at'],
            'scope' => [
                'account_count' => $scope['account_count'],
                'owner_wide' => false,
                'currency' => $scope['currency'],
                'scale' => $scope['scale'],
            ],
            'selected_month' => $summary['selected_month'],
            'qualified' => $summary['qualified'],
            'sample_window' => [
                'first_month' => $sample['first_month'],
                'last_month' => $sample['last_month'],
                'max_complete_months' => $sample['max_complete_months'],
                'count' => $sample['count'],
            ],
            'metrics' => [
                'income' => self::metric('minor', $actual['income_minor'] ?? null, 'unknown'),
                'net_expense' => self::metric('minor', $actual['net_expense_minor'] ?? null, 'unknown'),
                'savings' => self::metric('minor', $actual['savings_minor'] ?? null, 'unknown'),
                'savings_rate' => self::metric('percent_ratio', $actual['savings_rate_percent'] ?? null,
                    $actual === null ? 'unknown' : 'undefined'),
                'measured_monthly_savings' => self::metric('minor_ratio', $sample['measured_monthly_savings_minor'], 'unknown'),
                'weighted_savings_rate' => self::metric('percent_ratio', $sample['weighted_savings_rate_percent'],
                    $sample['count'] === 0 ? 'unknown' : 'undefined'),
                'declared_estimate' => self::metric('minor', $sample['declared_estimate_monthly_minor'], 'not_declared',
                    'owner_declared_not_measured'),
                'net_worth' => self::metric('minor', null, 'unsupported'),
            ],
            'posting_authority' => false,
        ]);
    }

    /** Fixed semantic keys; labels, formatting and escaping belong to reviewed renderers. */
    public function toArray(): array
    {
        return $this->data;
    }

    private static function metric(string $kind, string|array|null $value, string $absent,
        string $present = 'known'): array
    {
        return ['kind' => $kind, 'state' => $value === null ? $absent : $present, 'value' => $value];
    }
}
