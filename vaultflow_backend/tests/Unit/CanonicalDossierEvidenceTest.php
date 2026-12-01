<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Export\CanonicalDossierEvidence;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CanonicalDossierEvidenceTest extends TestCase
{
    private const ID = '00000000-0000-4000-8000-000000000003';

    private function read(): array
    {
        $scope = ['contract_version' => 1, 'required_asset_ids' => [self::ID], 'currency' => 'EUR',
            'scale' => 2, 'scope_is_owner_wide' => false, 'posting_authority' => false];
        $range = ['start' => '2024-02-01', 'end' => '2024-02-29'];
        $coverage = ['covered' => [], 'missing' => [$range], 'status' => 'unobserved'];
        $account = ['asset_id' => self::ID, 'coverage' => ['source' => $coverage, 'resolved_evidence' => $coverage,
            'review_required' => $coverage, 'posted' => null], 'attestation_id' => null,
            'attestation_digest' => null, 'attestation_current' => 'unknown',
            'observed_accepted_subtotal' => null, 'blockers' => ['source_coverage_incomplete']];
        return $scope + ['contract' => 'p3_financial_dossier_read', 'basis' => 'current_scoped_evidence',
            'immutable_snapshot' => false, 'net_worth' => null, 'net_worth_status' => 'not_supported_by_contract',
            'observed_at' => '2024-03-01T10:00:00+00:00', 'ignored' => 'synthetic-private',
            'selected_month' => $scope + ['basis' => 'current_scoped_month', 'month' => '2024-02',
                'period' => $range, 'qualified' => false, 'actual' => null,
                'accounts' => [$account], 'blockers' => ['source_coverage_incomplete']],
            'savings_measurement' => $scope + ['window' => ['first_month' => '2024-02', 'last_month' => '2024-02', 'max_complete_months' => 1],
                'sample_count' => 0, 'sample' => [], 'excluded' => [['month' => '2024-02', 'blockers' => ['source_coverage_incomplete']]],
                'measured_monthly_savings_minor' => null, 'weighted_savings_rate_percent' => null,
                'declared_estimate_monthly_minor' => null, 'estimate_basis' => null],
            'selected_month_observations' => [['asset_id' => self::ID, 'denominations' => [],
                'legacy_evidence' => ['counts' => ['unresolved_transfer' => 2], 'included_in_postings' => false, 'coverage_known' => false],
                'basis' => 'current_canonical_observation', 'complete_external_totals' => null, 'posting_authority' => false]]];
    }

    private function snapshot(array $read): CanonicalDossierEvidence
    {
        return CanonicalDossierEvidence::fromAuthorizedRead($read, [self::ID], '2024-02', '2024-02', '2024-02', 1, 'EUR', 2);
    }

    public function test_internal_evidence_retains_unknown_and_is_separate_from_summary(): void
    {
        $read = $this->read();
        $snapshot = $this->snapshot($read);
        $evidence = $snapshot->internalEvidence();
        self::assertSame([self::ID], $evidence['required_asset_ids']);
        self::assertNull($evidence['selected_month']['accounts'][0]['coverage']['posted']);
        self::assertSame(2, $evidence['observations'][0]['legacy_evidence']['counts']['unresolved_transfer']);
        self::assertSame('2024-02', $evidence['excluded'][0]['month']);
        self::assertNull($snapshot->summary()->toArray()['actual']);
        self::assertStringNotContainsString(self::ID, json_encode($snapshot->summary()->toArray(), JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('synthetic-private', json_encode($evidence, JSON_THROW_ON_ERROR));
        self::assertSame($snapshot->contentDigest(), $this->snapshot($read)->contentDigest());
        $read['selected_month_observations'][0]['legacy_evidence']['counts']['unresolved_transfer'] = 3;
        self::assertNotSame($snapshot->contentDigest(), $this->snapshot($read)->contentDigest());
        $evidence['observations'][0]['legacy_evidence']['counts']['unresolved_transfer'] = 9;
        self::assertSame(2, $snapshot->internalEvidence()['observations'][0]['legacy_evidence']['counts']['unresolved_transfer']);
    }

    public function test_missing_or_foreign_evidence_and_unbounded_values_fail_closed(): void
    {
        $cases = [];
        $r = $this->read();
        $r['selected_month']['accounts'][0]['asset_id'] = '00000000-0000-4000-8000-000000000004';
        $cases[] = $r;
        $r = $this->read();
        $r['selected_month_observations'] = [];
        $cases[] = $r;
        $r = $this->read();
        $r['savings_measurement']['excluded'] = [];
        $cases[] = $r;
        $r = $this->read();
        $r['savings_measurement']['excluded'][] = $r['savings_measurement']['excluded'][0];
        $cases[] = $r;
        $r = $this->read();
        $r['selected_month']['accounts'][0]['attestation_digest'] = 'bad';
        $cases[] = $r;
        $r = $this->read();
        $r['selected_month_observations'][0]['legacy_evidence']['counts']['unresolved_transfer'] = 1.5;
        $cases[] = $r;
        $r = $this->read();
        $r['selected_month_observations'][0]['denominations'] = [str_repeat('x', 1025)];
        $cases[] = $r;
        foreach ($cases as $case) {
            try {
                $this->snapshot($case);
                self::fail('Invalid evidence accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier evidence input.', $error->getMessage());
            }
        }
    }
}
