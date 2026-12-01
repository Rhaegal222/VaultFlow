<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Export\CanonicalDossierRenderInput;
use App\Services\Export\CanonicalDossierSnapshot;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CanonicalDossierSnapshotTest extends TestCase
{
    private const ACCOUNT = '00000000-0000-4000-8000-000000000001';

    private function read(bool $qualified = true): array
    {
        $scope = ['contract_version' => 1, 'required_asset_ids' => [self::ACCOUNT],
            'currency' => 'EUR', 'scale' => 2, 'scope_is_owner_wide' => false, 'posting_authority' => false];
        $values = ['income_minor' => '9007199254740993', 'net_expense_minor' => '9007199254740993',
            'savings_minor' => '0', 'savings_rate_percent' => ['numerator' => '0', 'denominator' => '9007199254740993']];
        return $scope + ['contract' => 'p3_financial_dossier_read', 'basis' => 'current_scoped_evidence',
            'immutable_snapshot' => false, 'net_worth' => null, 'net_worth_status' => 'not_supported_by_contract',
            'observed_at' => '2038-05-01T12:00:00+00:00', 'email' => 'synthetic@example.test',
            'selected_month' => $scope + ['basis' => 'current_scoped_month', 'month' => '2038-04',
                'qualified' => $qualified, 'actual' => $qualified ? $values : null, 'net_worth' => null,
                'accounts' => [['attestation_digest' => 'synthetic-hidden']], 'blockers' => ['synthetic-hidden']],
            'savings_measurement' => $scope + ['window' => ['first_month' => '2038-03', 'last_month' => '2038-04', 'max_complete_months' => 2],
                'sample_count' => $qualified ? 1 : 0,
                'measured_monthly_savings_minor' => $qualified ? ['numerator' => '0', 'denominator' => '1'] : null,
                'weighted_savings_rate_percent' => $qualified ? $values['savings_rate_percent'] : null,
                'declared_estimate_monthly_minor' => '-29', 'estimate_basis' => 'owner_declared_not_measured']];
    }

    private function snapshot(array $read, array $ids = [self::ACCOUNT]): CanonicalDossierSnapshot
    {
        return CanonicalDossierSnapshot::fromAuthorizedRead($read, $ids, '2038-04', '2038-03', '2038-04', 2, 'EUR', 2);
    }

    public function test_exact_summary_is_immutable_and_allowlisted(): void
    {
        $read = $this->read();
        $snapshot = $this->snapshot($read);
        $copy = $snapshot->toArray();
        self::assertSame($read['selected_month']['actual'], $copy['actual']);
        self::assertSame(['numerator' => '0', 'denominator' => '1'], $copy['sample']['measured_monthly_savings_minor']);
        self::assertSame('-29', $copy['sample']['declared_estimate_monthly_minor']);
        self::assertSame('2038-05-01T12:00:00+00:00', $copy['observed_at']);
        self::assertSame(['account_count' => 1, 'owner_wide' => false, 'currency' => 'EUR', 'scale' => 2], $copy['scope']);
        self::assertNull($copy['net_worth']);
        self::assertFalse($copy['posting_authority']);
        $encoded = json_encode($copy, JSON_THROW_ON_ERROR);
        foreach ([self::ACCOUNT, 'synthetic@example.test', 'synthetic-hidden', 'attestation_digest'] as $hidden) {
            self::assertStringNotContainsString($hidden, $encoded);
        }
        $copy['actual']['income_minor'] = '7';
        $read['selected_month']['actual']['income_minor'] = '8';
        self::assertSame('9007199254740993', $snapshot->toArray()['actual']['income_minor']);
    }

    public function test_unknown_does_not_become_zero_or_declared_estimate(): void
    {
        $summary = $this->snapshot($this->read(false))->toArray();
        self::assertFalse($summary['qualified']);
        self::assertNull($summary['actual']);
        self::assertSame(0, $summary['sample']['count']);
        self::assertNull($summary['sample']['measured_monthly_savings_minor']);
        self::assertNull($summary['sample']['weighted_savings_rate_percent']);
        self::assertSame('-29', $summary['sample']['declared_estimate_monthly_minor']);
    }

    public function test_nonzero_and_zero_income_rates_are_preserved_without_recalculation(): void
    {
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '200', 'net_expense_minor' => '250',
            'savings_minor' => '-50', 'savings_rate_percent' => ['numerator' => '-5000', 'denominator' => '200']];
        self::assertSame($r['selected_month']['actual'], $this->snapshot($r)->toArray()['actual']);
        $r['selected_month']['actual'] = ['income_minor' => '0', 'net_expense_minor' => '250',
            'savings_minor' => '-250', 'savings_rate_percent' => null];
        $r['savings_measurement']['weighted_savings_rate_percent'] = null;
        self::assertSame($r['selected_month']['actual'], $this->snapshot($r)->toArray()['actual']);
        self::assertNull($this->snapshot($r)->toArray()['sample']['weighted_savings_rate_percent']);
        $r['selected_month']['actual']['savings_rate_percent'] = ['numerator' => '0', 'denominator' => '1'];
        $this->expectException(InvalidArgumentException::class);
        $this->snapshot($r);
    }

    public function test_observed_at_requires_valid_civil_timestamp_and_offset(): void
    {
        foreach (['2024-02-29T10:00:00Z', '2024-02-29T11:30:00+01:30',
            '2024-02-29T05:00:00-05:00'] as $timestamp) {
            $r = $this->read();
            $r['observed_at'] = $timestamp;
            self::assertSame($timestamp, $this->snapshot($r)->toArray()['observed_at']);
        }
        foreach (['0000-01-01T00:00:00Z', '2023-02-29T10:00:00Z',
            '2024-02-30T10:00:00Z', '2024-02-29T24:00:00Z',
            '2024-02-29T10:60:00Z', '2024-02-29T10:00:60Z',
            '2024-02-29T10:00:00+25:00', '2024-02-29T10:00:00-24:00',
            '2024-02-29T10:00:00+01:60', '2024-02-29T10:00:00',
            '2024-02-29T10:00:00Zsuffix'] as $timestamp) {
            $r = $this->read();
            $r['observed_at'] = $timestamp;
            try {
                $this->snapshot($r);
                self::fail('Invalid observation timestamp accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier summary input.', $error->getMessage());
            }
        }
    }

    public function test_renderer_input_preserves_exact_values_and_has_fixed_summary_only_keys(): void
    {
        $r = $this->read();
        $snapshot = $this->snapshot($r);
        $input = CanonicalDossierRenderInput::fromSnapshot($snapshot);
        $data = $input->toArray();
        self::assertSame([
            'contract', 'contract_version', 'observed_at', 'scope', 'selected_month',
            'qualified', 'sample_window', 'metrics', 'posting_authority',
        ], array_keys($data));
        self::assertSame([
            'income', 'net_expense', 'savings', 'savings_rate', 'measured_monthly_savings',
            'weighted_savings_rate', 'declared_estimate', 'net_worth',
        ], array_keys($data['metrics']));
        self::assertSame(['minor', 'known', '9007199254740993'], array_values($data['metrics']['income']));
        self::assertSame(['minor', 'known', '0'], array_values($data['metrics']['savings']));
        self::assertSame(['percent_ratio', 'known', ['numerator' => '0', 'denominator' => '9007199254740993']],
            array_values($data['metrics']['savings_rate']));
        self::assertSame(['minor_ratio', 'known', ['numerator' => '0', 'denominator' => '1']],
            array_values($data['metrics']['measured_monthly_savings']));
        self::assertSame(['minor', 'owner_declared_not_measured', '-29'], array_values($data['metrics']['declared_estimate']));
        self::assertSame(['minor', 'unsupported', null], array_values($data['metrics']['net_worth']));
        self::assertSame(['account_count' => 1, 'owner_wide' => false, 'currency' => 'EUR', 'scale' => 2], $data['scope']);
        self::assertSame(['first_month' => '2038-03', 'last_month' => '2038-04', 'max_complete_months' => 2, 'count' => 1],
            $data['sample_window']);
        self::assertFalse($data['posting_authority']);
        $encoded = json_encode($data, JSON_THROW_ON_ERROR);
        foreach ([self::ACCOUNT, 'synthetic@example.test', 'synthetic-hidden', 'attestation_digest', 'required_asset_ids'] as $hidden) {
            self::assertStringNotContainsString($hidden, $encoded);
        }
        $data['metrics']['income']['value'] = '7';
        $r['selected_month']['actual']['income_minor'] = '8';
        self::assertSame('9007199254740993', $input->toArray()['metrics']['income']['value']);
    }

    public function test_renderer_input_distinguishes_unknown_undefined_and_signed_exact_values(): void
    {
        $r = $this->read(false);
        $unknown = CanonicalDossierRenderInput::fromSnapshot($this->snapshot($r))->toArray();
        self::assertSame(['minor', 'unknown', null], array_values($unknown['metrics']['income']));
        self::assertSame(['percent_ratio', 'unknown', null], array_values($unknown['metrics']['savings_rate']));
        self::assertSame(['minor_ratio', 'unknown', null], array_values($unknown['metrics']['measured_monthly_savings']));
        self::assertSame(['percent_ratio', 'unknown', null], array_values($unknown['metrics']['weighted_savings_rate']));
        self::assertSame(['minor', 'owner_declared_not_measured', '-29'], array_values($unknown['metrics']['declared_estimate']));
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '0', 'net_expense_minor' => '9223372036854775808',
            'savings_minor' => '-9223372036854775808', 'savings_rate_percent' => null];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-9223372036854775808', 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = null;
        $r['savings_measurement']['declared_estimate_monthly_minor'] = null;
        $r['savings_measurement']['estimate_basis'] = null;
        $known = CanonicalDossierRenderInput::fromSnapshot($this->snapshot($r))->toArray();
        self::assertSame(['minor', 'known', '0'], array_values($known['metrics']['income']));
        self::assertSame(['minor', 'known', '-9223372036854775808'], array_values($known['metrics']['savings']));
        self::assertSame(['percent_ratio', 'undefined', null], array_values($known['metrics']['savings_rate']));
        self::assertSame(['percent_ratio', 'undefined', null], array_values($known['metrics']['weighted_savings_rate']));
        self::assertSame(['minor', 'not_declared', null], array_values($known['metrics']['declared_estimate']));
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '200', 'net_expense_minor' => '250',
            'savings_minor' => '-50', 'savings_rate_percent' => ['numerator' => '-5000', 'denominator' => '200']];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-50', 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = $r['selected_month']['actual']['savings_rate_percent'];
        $negative = CanonicalDossierRenderInput::fromSnapshot($this->snapshot($r))->toArray();
        self::assertSame(['percent_ratio', 'known', ['numerator' => '-5000', 'denominator' => '200']],
            array_values($negative['metrics']['savings_rate']));
    }

    public function test_mismatched_scope_and_malformed_authority_fail_closed(): void
    {
        $cases = [];
        foreach (['contract_version' => 2, 'posting_authority' => true, 'scope_is_owner_wide' => true, 'net_worth' => '0'] as $key => $value) {
            $r = $this->read();
            $r[$key] = $value;
            $cases[] = $r;
        }
        foreach (['currency' => 'USD', 'scale' => 3, 'month' => '2038-03', 'required_asset_ids' => []] as $key => $value) {
            $r = $this->read();
            $r['selected_month'][$key] = $value;
            $cases[] = $r;
        }
        foreach ([0, 1.0, '01', str_repeat('9', 129)] as $value) {
            $r = $this->read();
            $r['selected_month']['actual']['income_minor'] = $value;
            $cases[] = $r;
        }
        $r = $this->read(false);
        $r['selected_month']['actual'] = ['income_minor' => '0'];
        $cases[] = $r;
        $r = $this->read();
        $r['savings_measurement']['measured_monthly_savings_minor']['denominator'] = '0';
        $cases[] = $r;
        $r = $this->read();
        $r['savings_measurement']['sample_count'] = 3;
        $cases[] = $r;
        $r = $this->read();
        unset($r['savings_measurement']['weighted_savings_rate_percent']);
        $cases[] = $r;
        foreach ($cases as $case) {
            try {
                $this->snapshot($case);
                self::fail('Malformed canonical payload accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Unsupported canonical dossier summary input.', $error->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->snapshot($this->read(), ['00000000-0000-4000-8000-000000000002']);
    }
}
