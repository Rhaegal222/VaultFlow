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
                'period' => $range, 'qualified' => false, 'actual' => null, 'net_worth' => null,
                'accounts' => [$account], 'blockers' => ['source_coverage_incomplete']],
            'savings_measurement' => $scope + ['window' => ['first_month' => '2024-02', 'last_month' => '2024-02', 'max_complete_months' => 1],
                'sample_count' => 0, 'sample' => [], 'excluded' => [['month' => '2024-02', 'blockers' => ['source_coverage_incomplete']]],
                'measured_monthly_savings_minor' => null, 'weighted_savings_rate_percent' => null,
                'declared_estimate_monthly_minor' => null, 'estimate_basis' => null],
            'selected_month_observations' => [['asset_id' => self::ID, 'denominations' => [],
                'legacy_evidence' => ['counts' => ['unresolved_transfer' => 2, 'legacy_transfer_flag' => 0, 'unqualified_money' => 0, 'other' => 0, 'external_candidate' => 0], 'included_in_postings' => false, 'coverage_known' => false],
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

    private function qualifiedRead(): array
    {
        $r = $this->read();
        $range = $r['selected_month']['period'];
        $complete = ['covered' => [$range], 'missing' => [], 'status' => 'complete'];
        $account = &$r['selected_month']['accounts'][0];
        $account['coverage']['source'] = $complete;
        $account['coverage']['resolved_evidence'] = $complete;
        $account['coverage']['posted'] = $complete;
        $account['attestation_id'] = '00000000-0000-4000-8000-000000000005';
        $account['attestation_digest'] = str_repeat('a', 64);
        $account['attestation_current'] = 'current';
        $account['blockers'] = [];
        $account['observed_accepted_subtotal'] = ['income_minor' => '200', 'expense_minor' => '250'];
        unset($account);
        $actual = ['income_minor' => '200', 'net_expense_minor' => '250', 'savings_minor' => '-50',
            'savings_rate_percent' => ['numerator' => '-5000', 'denominator' => '200']];
        $r['selected_month']['qualified'] = true;
        $r['selected_month']['actual'] = $actual;
        $r['selected_month']['blockers'] = [];
        $r['savings_measurement']['sample_count'] = 1;
        $r['savings_measurement']['sample'] = [['month' => '2024-02', 'actual' => $actual,
            'accounts' => $r['selected_month']['accounts']]];
        $r['savings_measurement']['excluded'] = [];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-50', 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = $actual['savings_rate_percent'];
        $r['selected_month_observations'][0]['legacy_evidence']['counts']['unresolved_transfer'] = 0;
        $r['selected_month_observations'][0]['denominations'] = [
            ['currency' => 'EUR', 'scale' => 2, 'buckets' => [
                'accepted_documentary_cash_expense' => ['count' => 1, 'credits_minor' => '0',
                    'debits_minor' => '250', 'net_minor' => '-250'],
                'accepted_documentary_salary_income' => ['count' => 1, 'credits_minor' => '200',
                    'debits_minor' => '0', 'net_minor' => '200'],
            ]],
        ];

        return $r;
    }

    public function test_nonempty_sample_retains_qualified_attestation_and_exact_amounts(): void
    {
        $r = $this->qualifiedRead();
        $snapshot = $this->snapshot($r);
        $e = $snapshot->internalEvidence();
        self::assertSame('current', $e['sample'][0]['accounts'][0]['attestation_current']);
        self::assertSame(str_repeat('a', 64), $e['sample'][0]['accounts'][0]['attestation_digest']);
        self::assertSame('complete', $e['selected_month']['accounts'][0]['coverage']['posted']['status']);
        self::assertSame('-5000', $e['sample'][0]['actual']['savings_rate_percent']['numerator']);
        self::assertSame('-50', $snapshot->summary()->toArray()['actual']['savings_minor']);
        self::assertStringNotContainsString(str_repeat('a', 64), json_encode($snapshot->summary()->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_qualified_selected_month_can_be_excluded_by_sample_limit_only(): void
    {
        $r = $this->qualifiedRead();
        $r['observed_at'] = '2024-04-01T10:00:00+00:00';
        $measurement = &$r['savings_measurement'];
        $measurement['window']['last_month'] = '2024-03';
        $row = &$measurement['sample'][0];
        $row['month'] = '2024-03';
        $range = ['start' => '2024-03-01', 'end' => '2024-03-31'];
        $complete = ['covered' => [$range], 'missing' => [], 'status' => 'complete'];
        $unobserved = ['covered' => [], 'missing' => [$range], 'status' => 'unobserved'];
        $row['accounts'][0]['coverage'] = ['source' => $complete, 'resolved_evidence' => $complete,
            'review_required' => $unobserved, 'posted' => $complete];
        $row['accounts'][0]['attestation_id'] = '00000000-0000-4000-8000-000000000006';
        $row['accounts'][0]['attestation_digest'] = str_repeat('b', 64);
        $measurement['excluded'] = [['month' => '2024-02', 'blockers' => ['sample_limit']]];
        unset($row, $measurement);
        $project = static fn (array $input, int $limit = 1): CanonicalDossierEvidence =>
            CanonicalDossierEvidence::fromAuthorizedRead($input, [self::ID], '2024-02', '2024-02', '2024-03', $limit, 'EUR', 2);
        $snapshot = $project($r);
        $e = $snapshot->internalEvidence();
        self::assertTrue($snapshot->summary()->toArray()['qualified']);
        self::assertSame('-50', $snapshot->summary()->toArray()['actual']['savings_minor']);
        self::assertSame('2024-03', $e['sample'][0]['month']);
        self::assertSame([['blockers' => ['sample_limit'], 'month' => '2024-02']], $e['excluded']);
        self::assertSame(str_repeat('a', 64), $e['selected_month']['accounts'][0]['attestation_digest']);
        self::assertSame(str_repeat('b', 64), $e['sample'][0]['accounts'][0]['attestation_digest']);
        $wrong = $r;
        $wrong['savings_measurement']['excluded'][0]['blockers'] = ['source_coverage_incomplete'];
        $notFull = $r;
        $notFull['savings_measurement']['window']['max_complete_months'] = 2;
        foreach ([[$wrong, 1], [$notFull, 2]] as [$input, $limit]) {
            try {
                $project($input, $limit);
                self::fail('Contradictory sample exclusion accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier evidence input.', $error->getMessage());
            }
        }
    }

    public function test_sample_and_exclusion_order_preserve_latest_qualified_months(): void
    {
        $r = $this->qualifiedRead();
        $r['observed_at'] = '2024-05-01T10:00:00+00:00';
        $measurement = &$r['savings_measurement'];
        $measurement['window'] = ['first_month' => '2024-01', 'last_month' => '2024-04', 'max_complete_months' => 2];
        $march = $measurement['sample'][0];
        $march['month'] = '2024-03';
        $range = ['start' => '2024-03-01', 'end' => '2024-03-31'];
        $complete = ['covered' => [$range], 'missing' => [], 'status' => 'complete'];
        $unobserved = ['covered' => [], 'missing' => [$range], 'status' => 'unobserved'];
        $march['accounts'][0]['coverage'] = ['source' => $complete, 'resolved_evidence' => $complete,
            'review_required' => $unobserved, 'posted' => $complete];
        $march['accounts'][0]['attestation_id'] = '00000000-0000-4000-8000-000000000006';
        $march['accounts'][0]['attestation_digest'] = str_repeat('b', 64);
        array_unshift($measurement['sample'], $march);
        $measurement['sample_count'] = 2;
        $measurement['measured_monthly_savings_minor'] = ['numerator' => '-100', 'denominator' => '2'];
        $measurement['weighted_savings_rate_percent'] = ['numerator' => '-10000', 'denominator' => '400'];
        $measurement['excluded'] = [
            ['month' => '2024-04', 'blockers' => ['source_coverage_incomplete']],
            ['month' => '2024-01', 'blockers' => ['sample_limit']],
        ];
        unset($measurement);
        $project = static fn (array $input): CanonicalDossierEvidence =>
            CanonicalDossierEvidence::fromAuthorizedRead($input, [self::ID], '2024-02', '2024-01', '2024-04', 2, 'EUR', 2);
        $e = $project($r)->internalEvidence();
        self::assertSame(['2024-03', '2024-02'], array_column($e['sample'], 'month'));
        self::assertSame(['2024-04', '2024-01'], array_column($e['excluded'], 'month'));
        self::assertSame(['sample_limit'], $e['excluded'][1]['blockers']);
        self::assertSame('-100', $e['summary']['sample']['measured_monthly_savings_minor']['numerator']);
        $cases = [];
        $wrong = $r;
        $wrong['savings_measurement']['sample'] = array_reverse($wrong['savings_measurement']['sample']);
        $cases[] = $wrong;
        $wrong = $r;
        $wrong['savings_measurement']['excluded'] = array_reverse($wrong['savings_measurement']['excluded']);
        $cases[] = $wrong;
        $wrong = $r;
        $wrong['savings_measurement']['excluded'][0]['blockers'] = ['sample_limit'];
        $cases[] = $wrong;
        $wrong = $r;
        $wrong['savings_measurement']['excluded'][1]['blockers'][] = 'source_coverage_incomplete';
        $cases[] = $wrong;
        foreach ($cases as $case) {
            try {
                $project($case);
                self::fail('Inconsistent latest-qualified sample accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier evidence input.', $error->getMessage());
            }
        }
    }

    public function test_partial_coverage_and_multiple_denominations_are_not_aggregated(): void
    {
        $r = $this->read();
        $r['selected_month']['accounts'][0]['coverage']['source'] = [
            'covered' => [['start' => '2024-02-01', 'end' => '2024-02-15']],
            'missing' => [['start' => '2024-02-16', 'end' => '2024-02-29']], 'status' => 'partial'];
        $r['selected_month_observations'][0]['denominations'] = [
            ['currency' => 'EUR', 'scale' => 2, 'buckets' => ['unposted_evidence' =>
                ['count' => 1, 'credits_minor' => '100', 'debits_minor' => '0', 'net_minor' => '100']]],
            ['currency' => 'JPY', 'scale' => 0, 'buckets' => ['unposted_evidence' =>
                ['count' => 1, 'credits_minor' => '0', 'debits_minor' => '200', 'net_minor' => '-200']]]];
        $snapshot = $this->snapshot($r);
        $e = $snapshot->internalEvidence();
        self::assertSame('partial', $e['selected_month']['accounts'][0]['coverage']['source']['status']);
        self::assertSame(['EUR', 'JPY'], array_column($e['observations'][0]['denominations'], 'currency'));
        self::assertSame('-200', $e['observations'][0]['denominations'][1]['buckets']['unposted_evidence']['net_minor']);
        self::assertNull($snapshot->summary()->toArray()['actual']);
    }

    public function test_invalid_nested_shape_and_selected_sample_disagreement_fail_closed(): void
    {
        $cases = [];
        $r = $this->qualifiedRead();
        $r['selected_month']['period']['end'] = '2024-02-28';
        $cases[] = $r;
        $r = $this->qualifiedRead();
        $r['savings_measurement']['sample'][0]['actual']['savings_rate_percent'] = null;
        $cases[] = $r;
        $r = $this->qualifiedRead();
        $r['savings_measurement']['sample'][0]['actual']['savings_minor'] = '-51';
        $cases[] = $r;
        $r = $this->qualifiedRead();
        $r['savings_measurement']['sample'][0]['accounts'][0]['attestation_digest'] = str_repeat('b', 64);
        $cases[] = $r;
        $r = $this->qualifiedRead();
        $r['selected_month']['accounts'][0]['coverage']['posted']['missing'] = [$r['selected_month']['period']];
        $cases[] = $r;
        $r = $this->read();
        $r['selected_month']['accounts'][0]['coverage']['source']['missing'][0]['end'] = '2024-02-30';
        $cases[] = $r;
        foreach ($cases as $case) {
            try {
                $this->snapshot($case);
                self::fail('Inconsistent nested evidence accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier evidence input.', $error->getMessage());
            }
        }
    }

    public function test_aggregate_json_budget_counts_escaped_scalars_before_projection(): void
    {
        $r = $this->read();
        $expected = $this->snapshot($r)->contentDigest();
        $r['synthetic_padding'] = [];
        $base = strlen(json_encode($r, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        // Each control byte needs six JSON bytes. Each list item adds two
        // quotes and, except the first, a comma.
        $chunk = str_repeat(chr(1), 1024);
        $chunks = intdiv(8 * 1024 * 1024 - $base - 1027, 6147);
        $r['synthetic_padding'] = array_fill(0, $chunks, $chunk);
        $remaining = 8 * 1024 * 1024 - $base - $chunks * 6147 + 1;
        while ($remaining > 1026) {
            $cost = min(1026, $remaining - 3);
            $r['synthetic_padding'][] = str_repeat('x', $cost - 3);
            $remaining -= $cost;
        }
        $r['synthetic_padding'][] = str_repeat('x', $remaining - 3);
        self::assertSame(8 * 1024 * 1024, strlen(json_encode($r, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)));
        self::assertSame($expected, $this->snapshot($r)->contentDigest());
        $last = array_key_last($r['synthetic_padding']);
        $r['synthetic_padding'][$last] .= 'x';
        self::assertSame(8 * 1024 * 1024 + 1, strlen(json_encode($r, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)));
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported canonical dossier evidence input.');
        $this->snapshot($r);
    }

    public function test_aggregate_node_depth_and_invalid_scalar_budgets_fail_closed(): void
    {
        $r = $this->read();
        $expected = $this->snapshot($r)->contentDigest();
        $r['synthetic_padding'] = [];
        $count = static function (mixed $value) use (&$count): int {
            if (! is_array($value)) {
                return 1;
            }
            $nodes = 1;
            foreach ($value as $item) {
                $nodes += $count($item);
            }

            return $nodes;
        };
        $r['synthetic_padding'] = array_fill(0, 500000 - $count($r), null);
        self::assertSame($expected, $this->snapshot($r)->contentDigest());
        $r['synthetic_padding'][] = null;
        $cases = [$r];
        unset($r);
        $r = $this->read();
        $nested = null;
        for ($i = 0; $i < 17; $i++) {
            $nested = [$nested];
        }
        $r['synthetic_padding'] = $nested;
        $cases[] = $r;
        foreach ([str_repeat('x', 1025), chr(255), 1.5, (object) []] as $value) {
            $r = $this->read();
            $r['synthetic_padding'] = $value;
            $cases[] = $r;
        }
        foreach ($cases as $case) {
            try {
                $this->snapshot($case);
                self::fail('Oversized or unsupported evidence input accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier evidence input.', $error->getMessage());
            }
        }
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
