<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\BoundedDocumentProcess;
use App\Services\Documents\PopplerPdfExtractor;
use App\Services\Documents\SmalotPdfExtractor;
use App\Services\Export\CanonicalDossierExactText;
use App\Services\Export\CanonicalDossierPdfRenderer;
use App\Services\Export\CanonicalDossierRenderInput;
use App\Services\Export\CanonicalDossierSnapshot;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Smalot\PdfParser\Parser;
use RuntimeException;
use Tests\Support\CanonicalPdfGeometryOracle;
use Tests\Support\CanonicalPdfMetadataOracle;
use Tests\Support\CanonicalPdfObjectOracle;
use Tests\Support\CanonicalPdfContentOracle;
use Tests\Support\CanonicalPdfResourceOracle;
use Tests\Support\CanonicalPdfEnvelopeOracle;
use Tests\Support\CanonicalPdfDictionaryOracle;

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

    public function test_exact_text_preserves_signed_amounts_and_unsimplified_ratios(): void
    {
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '200', 'net_expense_minor' => '250',
            'savings_minor' => '-50', 'savings_rate_percent' => ['numerator' => '-5000', 'denominator' => '200']];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-50', 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = $r['selected_month']['actual']['savings_rate_percent'];
        $input = CanonicalDossierRenderInput::fromSnapshot($this->snapshot($r));
        $original = $input->toArray();
        $data = CanonicalDossierExactText::project($input);
        self::assertSame('p5_canonical_dossier_exact_text', $data['contract']);
        self::assertSame('2.00 EUR', $data['metrics']['income']['exact_text']);
        self::assertSame('2.50 EUR', $data['metrics']['net_expense']['exact_text']);
        self::assertSame('-0.50 EUR', $data['metrics']['savings']['exact_text']);
        self::assertSame('(-5000 / 200) %', $data['metrics']['savings_rate']['exact_text']);
        self::assertSame('(-0.50 / 1) EUR', $data['metrics']['measured_monthly_savings']['exact_text']);
        self::assertSame('(-5000 / 200) %', $data['metrics']['weighted_savings_rate']['exact_text']);
        self::assertSame('-0.29 EUR', $data['metrics']['declared_estimate']['exact_text']);
        self::assertNull($data['metrics']['net_worth']['exact_text']);
        foreach ($data['metrics'] as $name => $metric) {
            unset($metric['exact_text']);
            self::assertSame($original['metrics'][$name], $metric);
        }
        self::assertSame($original, $input->toArray());
    }

    public function test_exact_text_handles_scale_extremes_and_large_values_without_rounding(): void
    {
        foreach ([
            [0, 'JPY', '9223372036854775808', '9223372036854775808 JPY'],
            [2, 'EUR', '9007199254740993', '90071992547409.93 EUR'],
            [2, 'EUR', '0', '0.00 EUR'],
            [18, 'USD', '1', '0.000000000000000001 USD'],
            [18, 'USD', str_repeat('9', 128), str_repeat('9', 110).'.'.str_repeat('9', 18).' USD'],
        ] as [$scale, $currency, $amount, $expected]) {
            $r = $this->read(false);
            $r['currency'] = $r['selected_month']['currency'] = $r['savings_measurement']['currency'] = $currency;
            $r['scale'] = $r['selected_month']['scale'] = $r['savings_measurement']['scale'] = $scale;
            $r['savings_measurement']['declared_estimate_monthly_minor'] = $amount;
            $snapshot = CanonicalDossierSnapshot::fromAuthorizedRead($r, [self::ACCOUNT], '2038-04',
                '2038-03', '2038-04', 2, $currency, $scale);
            $data = CanonicalDossierExactText::project(CanonicalDossierRenderInput::fromSnapshot($snapshot));
            self::assertSame($expected, $data['metrics']['declared_estimate']['exact_text']);
            self::assertSame($amount, $data['metrics']['declared_estimate']['value']);
            self::assertSame('owner_declared_not_measured', $data['metrics']['declared_estimate']['state']);
            self::assertNull($data['metrics']['income']['exact_text']);
            self::assertSame('unknown', $data['metrics']['income']['state']);
        }
    }

    public function test_exact_text_retains_nonterminating_ratios_and_distinct_absence_states(): void
    {
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '0', 'net_expense_minor' => '1',
            'savings_minor' => '-1', 'savings_rate_percent' => null];
        $r['savings_measurement']['sample_count'] = 2;
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-1', 'denominator' => '2'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = null;
        $r['savings_measurement']['declared_estimate_monthly_minor'] = null;
        $r['savings_measurement']['estimate_basis'] = null;
        $data = CanonicalDossierExactText::project(CanonicalDossierRenderInput::fromSnapshot($this->snapshot($r)));
        self::assertSame('0.00 EUR', $data['metrics']['income']['exact_text']);
        self::assertSame('(-0.01 / 2) EUR', $data['metrics']['measured_monthly_savings']['exact_text']);
        foreach (['savings_rate' => 'undefined', 'weighted_savings_rate' => 'undefined',
            'declared_estimate' => 'not_declared', 'net_worth' => 'unsupported'] as $metric => $state) {
            self::assertSame($state, $data['metrics'][$metric]['state']);
            self::assertNull($data['metrics'][$metric]['exact_text']);
        }
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '3', 'net_expense_minor' => '2',
            'savings_minor' => '1', 'savings_rate_percent' => ['numerator' => '100', 'denominator' => '3']];
        $data = CanonicalDossierExactText::project(CanonicalDossierRenderInput::fromSnapshot($this->snapshot($r)));
        self::assertSame('(100 / 3) %', $data['metrics']['savings_rate']['exact_text']);
    }

    /** Ignore empty lines and edge indentation, never whitespace inside a line. */
    private function pdfLines(string $text): array
    {
        return array_values(array_filter(array_map(
            static fn (string $line): string => trim($line, " \t\r"),
            preg_split('/\r\n|\n|\r/', $text)
        ), static fn (string $line): bool => $line !== ''));
    }

    private function extractedCanonicalPdf(CanonicalDossierSnapshot $snapshot): array
    {
        $input = CanonicalDossierRenderInput::fromSnapshot($snapshot);
        $bytes = (new CanonicalDossierPdfRenderer())->render($input);
        self::assertStringStartsWith('%PDF-', $bytes);
        self::assertLessThanOrEqual(1048576, strlen($bytes));
        $result = (new SmalotPdfExtractor())->extract($bytes);
        self::assertCount(1, $result->pages);
        $text = $result->pages[0];
        $document = (new Parser())->parseContent($bytes);
        $details = $document->getDetails();
        self::assertSame('Canonical dossier - technical preview', $details['Title'] ?? null);
        foreach (['Author', 'Subject', 'Keywords'] as $field) {
            self::assertSame('', $details[$field] ?? '');
        }
        $metadata = json_encode($details, JSON_THROW_ON_ERROR);
        $hiddenMarkers = [self::ACCOUNT, 'synthetic@example.test', 'synthetic-hidden', 'attestation_digest', 'required_asset_ids'];
        $pageStream = CanonicalPdfObjectOracle::verify($document, $hiddenMarkers);
        foreach ($hiddenMarkers as $hidden) {
            self::assertStringNotContainsString($hidden, $text);
            self::assertStringNotContainsString($hidden, $metadata);
            self::assertStringNotContainsString($hidden, $bytes);
        }

        // Independently decode the Info dictionary, XMP, JavaScript and URL channels.
        // Fixed arguments and bounded stdin/stdout only; never save the PDF or log values.
        $process = new BoundedDocumentProcess();
        CanonicalPdfMetadataOracle::verify(
            $process->run(['pdfinfo', '-custom', '-isodates', '-enc', 'UTF-8', '-'], $bytes, 10, 4096),
            $process->run(['pdfinfo', '-meta', '-'], $bytes, 10, 65536),
            $process->run(['pdfinfo', '-js', '-'], $bytes, 10, 65536),
            $process->run(['pdfinfo', '-url', '-'], $bytes, 10, 65536),
        );
        // A second parser checks actual word positions in the generated PDF.
        $positioned = (new PopplerPdfExtractor($process))->extract($bytes);
        self::assertCount(1, $positioned->pages);
        self::assertSame([1], array_keys($positioned->positionedPages));
        $lines = $this->pdfLines($text);
        // Verify every decoded stream token and compare non-space payload in order.
        // Exact lines and whitespace remain independently checked below and by the caller.
        $usedResources = CanonicalPdfContentOracle::verify($pageStream, $lines);
        CanonicalPdfResourceOracle::verify($document, $usedResources);
        $infoId = array_search($document->getTrailer()->get('Info'), $document->getObjects(), true);
        self::assertIsString($infoId);
        CanonicalPdfEnvelopeOracle::verify($bytes, array_keys($document->getObjects()), $pageStream, $infoId);
        // Only these fabricated dossier fixtures may expose bounded numeric geometry diagnostics.
        self::assertSame($lines, CanonicalPdfGeometryOracle::lines($positioned->positionedPages[1], true));

        return $lines;
    }

    private function expectedPdfHeader(string $qualification, int $count, string $denomination = 'EUR; scale: 2'): array
    {
        return [
            'Canonical dossier - technical preview',
            'Observed at: 2038-05-01T12:00:00+00:00',
            'Selected month: 2038-04',
            'Qualified: '.$qualification,
            'Scope: 1 account(s); owner-wide: no',
            'Denomination: '.$denomination,
            'Sample: 2038-03 to 2038-04',
            'Sample count: '.$count.'; limit: 2',
            'Posting authority: no',
        ];
    }

    public function test_pdf_geometry_oracle_rejects_overlaps_and_out_of_bounds_boxes(): void
    {
        $word = static fn ($text, $x1, $y1, $x2, $y2): array => [
            'text' => $text, 'x_min' => $x1, 'y_min' => $y1, 'x_max' => $x2, 'y_max' => $y2,
        ];
        $page = ['width' => 595.28, 'height' => 841.89, 'words' => [
            $word('EUR', 60, 40, 74.4, 47), $word('2.00', 36, 40, 55.2, 47), $word('next', 36, 50.375, 55.2, 57.375),
        ]];
        self::assertSame(['2.00 EUR', 'next'], CanonicalPdfGeometryOracle::lines($page));
        $cases = [];
        foreach (['width' => 841.89, 'height' => 595.28] as $key => $value) {
            $p = $page;
            $p[$key] = $value;
            $cases[] = $p;
        }
        foreach ([[0, 'x_min', -1], [0, 'x_max', 590], [0, 'y_max', 835],
            [0, 'x_min', 54], [2, 'y_min', 45], [0, 'x_max', 59], [0, 'y_min', NAN],
            [0, 'x_min', 73], [2, 'y_min', 48]] as [$index, $key, $value]) {
            $p = $page;
            $p['words'][$index][$key] = $value;
            $cases[] = $p;
        }
        // Move the entire word without changing its width: zero and huge gaps
        // were accepted by the former reconstruction-only oracle.
        foreach ([[55.2, 69.6], [500, 514.4]] as [$left, $right]) {
            $p = $page;
            $p['words'][0]['x_min'] = $left;
            $p['words'][0]['x_max'] = $right;
            $cases[] = $p;
        }
        $p = $page;
        $p['words'][2]['y_min'] = 64;
        $p['words'][2]['y_max'] = 71;
        $cases[] = $p;
        $p = $page;
        $p['words'] = [];
        $cases[] = $p;
        foreach ($cases as $case) {
            try {
                CanonicalPdfGeometryOracle::lines($case);
                self::fail('Invalid PDF geometry accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF geometry.', $error->getMessage());
            }
        }
    }

    public function test_pdf_geometry_requires_the_header_blank_row_only(): void
    {
        $page = ['width' => 595.28, 'height' => 841.89, 'words' => []];
        for ($i = 0; $i < 11; $i++) {
            $y = 40 + 10.375 * $i + ($i >= 9 ? 10.375 : 0);
            $page['words'][] = ['text' => 'A', 'x_min' => 36, 'x_max' => 40.8, 'y_min' => $y, 'y_max' => $y + 7];
        }
        self::assertSame(array_fill(0, 11, 'A'), CanonicalPdfGeometryOracle::lines($page));
        for ($i = 9; $i < 11; $i++) {
            $page['words'][$i]['y_min'] -= 10.375;
            $page['words'][$i]['y_max'] -= 10.375;
        }
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unexpected technical PDF geometry.');
        CanonicalPdfGeometryOracle::lines($page);
    }

    public function test_synthetic_pitch_diagnostics_remain_bounded_numeric_and_fail_closed(): void
    {
        $page = ['width' => 595.28, 'height' => 841.89, 'words' => []];
        for ($i = 0; $i < 75; $i++) {
            $y = 40 + 10 * $i;
            $page['words'][] = ['text' => 'SYNTHETIC', 'x_min' => 36, 'x_max' => 79.2, 'y_min' => $y, 'y_max' => $y + 6];
        }
        try {
            CanonicalPdfGeometryOracle::lines($page, true);
            self::fail('Invalid synthetic pitch accepted.');
        } catch (RuntimeException $error) {
            $message = $error->getMessage();
            self::assertStringStartsWith('Unexpected technical PDF geometry. Synthetic row pitch (row:observed/expected pt): 1:10.000/10.375', $message);
            self::assertStringContainsString('9:10.000/20.750', $message);
            self::assertStringEndsWith('56:10.000/10.375', $message);
            self::assertSame(55, substr_count($message, ','));
            self::assertStringNotContainsString('SYNTHETIC', $message);
        }
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unexpected technical PDF geometry.');
        CanonicalPdfGeometryOracle::lines($page);
    }

    public function test_calibrated_pdf_pitch_has_narrow_tolerance(): void
    {
        foreach ([10.375, 10.376, 10.276, 10.474, 10.274, 10.476, 12.0, 10.0, 20.75] as $i => $pitch) {
            $page = ['width' => 595.28, 'height' => 841.89, 'words' => [
                ['text' => 'A', 'x_min' => 36, 'x_max' => 40.8, 'y_min' => 40, 'y_max' => 46],
                ['text' => 'B', 'x_min' => 36, 'x_max' => 40.8, 'y_min' => 40 + $pitch, 'y_max' => 46 + $pitch],
            ]];
            if ($i < 4) {
                self::assertSame(['A', 'B'], CanonicalPdfGeometryOracle::lines($page));
                continue;
            }
            try {
                CanonicalPdfGeometryOracle::lines($page);
                self::fail('Out-of-tolerance pitch accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF geometry.', $error->getMessage());
            }
        }
    }

    public function test_decoded_pdf_metadata_oracle_rejects_unexpected_fields_and_active_content(): void
    {
        $base = "CreationDate: 2038-01-01T00:00:00Z\nProducer: dompdf 3.1.6 + CPDF\nTitle: Canonical dossier - technical preview\n";
        $urls = "Page  Type          URL\n";
        CanonicalPdfMetadataOracle::verify($base, '', '', $urls);
        $this->addToAssertionCount(1);
        $cases = [
            [$base."CustomField: synthetic\n", '', '', $urls],
            [$base."Author: synthetic\n", '', '', $urls],
            [$base."Creator: synthetic\n", '', '', $urls],
            [$base."Title: Canonical dossier - technical preview\n", '', '', $urls],
            [str_replace('dompdf 3.1.6 + CPDF', 'Other synthetic', $base), '', '', $urls],
            [str_replace('2038-01-01T00:00:00Z', 'synthetic', $base), '', '', $urls],
            [str_replace('Canonical dossier - technical preview', 'synthetic', $base), '', '', $urls],
            [$base, '<xmp>synthetic</xmp>', '', $urls],
            [$base, '', '/* synthetic */', $urls],
            [$base, '', '', $urls."1 Annotation https://example.test/\n"],
            [$base, '', '', ''],
            [str_repeat('x', 4097), '', '', $urls],
        ];
        foreach ($cases as $case) {
            try {
                CanonicalPdfMetadataOracle::verify(...$case);
                self::fail('Unexpected decoded PDF metadata accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF metadata or active content.', $error->getMessage());
            }
        }
    }

    /** Fabricated classic xref PDF with one FlateDecode page stream, no filesystem use. */
    private function objectOraclePdf(string $case): string
    {
        $content = gzcompress($case === 'compressed_marker'
            ? 'BT /F1 8 Tf (synthetic-hidden) Tj ET'
            : 'BT /F1 8 Tf (generic) Tj ET');
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R'.($case === 'custom_key' ? ' /Synthetic (fabricated)' : '').' >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 /Resources << /Font << /F1 6 0 R'
                .($case === 'nested_key' ? ' /Synthetic (fabricated)' : '').' >> >> >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R >>',
            '<< /Length '.strlen($content)." /Filter /FlateDecode >>\nstream\n".$content."\nendstream",
            '<< /Title (Canonical dossier - technical preview) >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
        ];
        if ($case === 'orphan_stream') {
            $objects[] = "<< /Length 3 >>\nstream\nabc\nendstream";
        } elseif ($case === 'orphan_filespec') {
            $objects[] = '<< /Type /Filespec /F (synthetic.txt) >>';
        } elseif ($case === 'orphan_embedded') {
            $objects[] = "<< /Type /EmbeddedFile /Length 3 >>\nstream\nabc\nendstream";
        }
        // Additional fixed role/value mutations for the actual parser.
        if ($case === 'wrong_pages') {
            $objects[0] = '<< /Type /Catalog /Pages 6 0 R >>';
        } elseif ($case === 'wrong_parent') {
            $objects[2] = str_replace('/Parent 2 0 R', '/Parent 1 0 R', $objects[2]);
        } elseif ($case === 'duplicate_contents') {
            $objects[2] = str_replace('/Contents 4 0 R', '/Contents [4 0 R 4 0 R]', $objects[2]);
        } elseif ($case === 'wrong_font_ref') {
            $objects[1] = str_replace('/F1 6 0 R', '/F1 5 0 R', $objects[1]);
        } elseif ($case === 'wrong_font_base') {
            $objects[5] = str_replace('/Courier', '/Helvetica', $objects[5]);
        } elseif ($case === 'wrong_encoding') {
            $objects[5] = str_replace('/Courier >>', '/Courier /Encoding /MacRomanEncoding >>', $objects[5]);
        } elseif ($case === 'wrong_count') {
            $objects[1] = str_replace('/Count 1', '/Count 2', $objects[1]);
        } elseif ($case === 'wrong_font_subtype') {
            $objects[5] = str_replace('/Type1', '/TrueType', $objects[5]);
        } elseif (in_array($case, ['opaque', 'transparent', 'blend', 'alpha_string'], true)) {
            $objects[1] = str_replace('/F1 6 0 R >>', '/F1 6 0 R >> /ExtGState << /GS1 7 0 R >>', $objects[1]);
            $objects[] = match ($case) {
                'opaque' => '<< /Type /ExtGState /BM /Normal /ca 1 /CA 1 >>',
                'transparent' => '<< /Type /ExtGState /BM /Normal /ca 0 >>',
                'blend' => '<< /Type /ExtGState /BM /Multiply /ca 1 >>',
                'alpha_string' => '<< /Type /ExtGState /BM /Normal /ca (1) >>',
            };
        }
        // Inventory mutations remain valid classic-xref fixture objects.
        if ($case === 'orphan_font') {
            $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
        } elseif ($case === 'orphan_catalog') {
            $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        } elseif ($case === 'orphan_outline') {
            $objects[] = '<< /Type /Outlines /Count 0 >>';
        } elseif ($case === 'orphan_state') {
            $objects[] = '<< /Type /ExtGState /BM /Normal /ca 1 >>';
        } elseif ($case === 'aliased_font') {
            $objects[1] = str_replace('/F1 6 0 R', '/F1 6 0 R /F2 6 0 R', $objects[1]);
        } elseif ($case === 'aliased_state') {
            $objects[1] = str_replace('/F1 6 0 R >>', '/F1 6 0 R >> /ExtGState << /GS1 7 0 R /GS2 7 0 R >>', $objects[1]);
            $objects[] = '<< /Type /ExtGState /BM /Normal /ca 1 >>';
        } elseif ($case === 'reachable_outline') {
            $objects[0] = str_replace('/Pages 2 0 R', '/Pages 2 0 R /Outlines 7 0 R', $objects[0]);
            $objects[] = '<< /Type /Outlines /Count 0 >>';
        } elseif ($case === 'reachable_second_font') {
            $objects[1] = str_replace('/F1 6 0 R', '/F1 6 0 R /F2 7 0 R', $objects[1]);
            $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        }
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 ".$size."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $trailerSize = $case === 'wrong_trailer_size' ? $size + 1 : $size;

        return $pdf."trailer\n<< /Size ".$trailerSize." /Root 1 0 R /Info 5 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    public function test_pdf_object_oracle_checks_decoded_streams_and_unexpected_objects(): void
    {
        CanonicalPdfObjectOracle::verify((new Parser())->parseContent($this->objectOraclePdf('ordinary')), ['synthetic-hidden']);
        $this->addToAssertionCount(1);
        foreach (['compressed_marker', 'custom_key', 'nested_key', 'orphan_stream', 'orphan_filespec', 'orphan_embedded'] as $case) {
            $bytes = $this->objectOraclePdf($case);
            self::assertStringNotContainsString('synthetic-hidden', $bytes);
            $document = (new Parser())->parseContent($bytes);
            try {
                CanonicalPdfObjectOracle::verify($document, ['synthetic-hidden']);
                self::fail('Unexpected decoded PDF object accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF object structure or decoded content.', $error->getMessage());
            }
        }
    }

    public function test_pdf_resource_oracle_binds_roles_fonts_and_graphics_states(): void
    {
        $used = ['fonts' => ['F1'], 'states' => []];
        foreach (['ordinary', 'opaque'] as $case) {
            $document = (new Parser())->parseContent($this->objectOraclePdf($case));
            CanonicalPdfResourceOracle::verify($document, $case === 'opaque'
                ? ['fonts' => ['F1'], 'states' => ['GS1']] : $used);
            $this->addToAssertionCount(1);
        }
        foreach (['wrong_pages', 'wrong_parent', 'duplicate_contents', 'wrong_font_ref',
            'wrong_font_base', 'wrong_encoding', 'wrong_count', 'wrong_font_subtype',
            'transparent', 'blend', 'alpha_string', 'ordinary'] as $case) {
            $document = (new Parser())->parseContent($this->objectOraclePdf($case));
            try {
                CanonicalPdfResourceOracle::verify($document, $case === 'ordinary'
                    ? ['fonts' => ['F1'], 'states' => ['GS9']] : $used);
                self::fail('Unexpected PDF role or resource accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF role or resource value.', $error->getMessage());
            }
        }
        $usedFromStream = CanonicalPdfContentOracle::verify(
            'q /GS1 gs BT 36 800 Td /F1 8 Tf [(A /F9 /GS9)] TJ ET Q',
            ['A /F9 /GS9'],
        );
        self::assertSame(['fonts' => ['F1'], 'states' => ['GS1']], $usedFromStream);
    }

    public function test_pdf_resource_inventory_rejects_typed_orphans_and_aliases(): void
    {
        $used = ['fonts' => ['F1'], 'states' => []];
        foreach (['ordinary', 'reachable_outline', 'reachable_second_font'] as $case) {
            $document = (new Parser())->parseContent($this->objectOraclePdf($case));
            CanonicalPdfObjectOracle::verify($document, ['synthetic-hidden']);
            CanonicalPdfResourceOracle::verify($document, $used);
            $this->addToAssertionCount(1);
        }
        foreach (['orphan_font', 'orphan_catalog', 'orphan_outline', 'orphan_state',
            'aliased_font', 'aliased_state', 'wrong_trailer_size'] as $case) {
            $document = (new Parser())->parseContent($this->objectOraclePdf($case));
            // The original structure-only oracle admits these parsed objects.
            CanonicalPdfObjectOracle::verify($document, ['synthetic-hidden']);
            try {
                CanonicalPdfResourceOracle::verify($document, $used);
                self::fail('Unexpected parsed PDF inventory accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF role or resource value.', $error->getMessage());
            }
        }
    }

    /** Fixed CPDF-shaped byte fixture, independent of the parser and renderer. */
    private function envelopeOraclePdf(string $case): string
    {
        $compressed = gzcompress('BT 36 800 Td /F1 8 Tf [(generic)] TJ ET');
        if ($case === 'compressed_suffix') {
            $compressed .= 'junk';
        }
        $length = strlen($compressed) + ($case === 'length' ? 1 : 0);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Count 1 >>',
            "<< /Filter /FlateDecode\n/Length $length >>\nstream\n$compressed\nendstream",
            '<< /Title (Fabricated) >>',
        ];
        if ($case === 'unindexed') {
            $objects[1] .= "\nendobj\n9 0 obj\n<< /Type /Font >>";
        }
        $pdf = '%PDF-1.7';
        $offsets = [];
        foreach ($objects as $i => $object) {
            $pdf .= "\n";
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n$object\nendobj";
        }
        $pdf .= "\n";
        $xref = strlen($pdf);
        $pdf .= "xref\n0 5\n0000000000 65535 f \n";
        foreach ($offsets as $i => $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset + ($case === 'offset' && $i === 1 ? 1 : 0));
        }
        $id = str_repeat('a', 32);
        $id2 = $case === 'id' ? str_repeat('b', 32) : $id;
        $pdf .= "trailer\n<<\n/Size 5\n/Root 1 0 R\n/Info 4 0 R\n/ID[<$id><$id2>]\n"
            .($case === 'prev' ? "/Prev 1\n" : '')
            .">>\nstartxref\n".($xref + ($case === 'startxref' ? 1 : 0))."\n%%EOF\n";

        return ($case === 'prefix' ? 'x' : '').$pdf.($case === 'suffix' ? 'extra' : '');
    }

    public function test_pdf_byte_envelope_binds_xref_trailer_and_compressed_stream(): void
    {
        $ids = ['1_0', '2_0', '3_0', '4_0'];
        $stream = 'BT 36 800 Td /F1 8 Tf [(generic)] TJ ET';
        CanonicalPdfEnvelopeOracle::verify($this->envelopeOraclePdf('ordinary'), $ids, $stream, '4_0');
        $this->addToAssertionCount(1);
        foreach (['length', 'compressed_suffix', 'unindexed', 'offset', 'id', 'prev',
            'startxref', 'suffix', 'prefix', 'wrong_inventory', 'wrong_decoded', 'wrong_info'] as $case) {
            try {
                CanonicalPdfEnvelopeOracle::verify(
                    $this->envelopeOraclePdf($case),
                    $case === 'wrong_inventory' ? ['1_0', '2_0', '3_0', '7_0'] : $ids,
                    $case === 'wrong_decoded' ? 'other' : $stream,
                    $case === 'wrong_info' ? '2_0' : '4_0',
                );
                self::fail('Unexpected PDF byte envelope accepted.');
            } catch (RuntimeException $error) {
                self::assertStringStartsWith('Unexpected technical PDF byte envelope:', $error->getMessage());
            }
        }
    }

    public function test_pdf_dictionary_oracle_rejects_duplicate_keys_and_inexact_scalars(): void
    {
        $ids = ['1_0', '2_0', '3_0'];
        foreach ([
            ['<< /Type /Pages /Count 1 /Kids [2 0 R] /MediaBox [0 0 595.280 841.890] >>', false],
            ['<< /Type /ExtGState /ca 1.000 /CA 1 /BM /Normal >>', false],
            ['<< /Type /Pages /Resources << /Font << /F1 2 0 R >> /ExtGState << /GS1 3 0 R >> >> >>', false],
            ['[/PDF /Text /ImageB /ImageC /ImageI]', false],
            ['<< /Title (A \\(B\\)) /Producer (Fabricated) >>', true],
        ] as [$body, $info]) {
            CanonicalPdfDictionaryOracle::verify($body, $ids, $info);
            $this->addToAssertionCount(1);
        }
        foreach ([
            ['<< /Type /Pages /Count 0 /Count 1 >>', false],
            ['<< /Type /Pages /C#6funt 1 >>', false],
            ['<< /Type /ExtGState /ca 0.99999999999999999999 >>', false],
            ['<< /Type /ExtGState /ca 1.00000000000000000001 >>', false],
            ['<< /Type /ExtGState /ca (1) >>', false],
            ['<< /Type /Pages /Count 1.000 >>', false],
            ['<< /Type /Pages /Count 01 >>', false],
            ['<< /Type /Pages /Kids [2 0 R 2 0 R] >>', false],
            ['<< /Type /Pages /Kids [9 0 R] >>', false],
            ['<< /Type /Pages /Resources << /Font << /F1 2 0 R /F1 3 0 R >> >> >>', false],
            ['<< /Type /Pages >> << /Type /Catalog >>', false],
            ['<< /Type /Pages /Synthetic (marker) >>', false],
            ['<< /Title (A) /Title (B) >>', true],
            ['<< /Title <4142> >>', true],
            ['<< /Title (A) /Type /Font >>', true],
            ['<< /Type /Font /Name /F#31 >>', false],
            ["<< /Type /Pages\n% synthetic\n/Count 1 >>", false],
        ] as [$body, $info]) {
            try {
                CanonicalPdfDictionaryOracle::verify($body, $ids, $info);
                self::fail('Unexpected PDF dictionary grammar accepted.');
            } catch (RuntimeException $error) {
                self::assertSame('Unexpected technical PDF dictionary grammar.', $error->getMessage());
            }
        }
    }

    public function test_pdf_content_oracle_restricts_operators_and_literal_payload(): void
    {
        $base = 'BT 36.000 800.000 Td /F1 8.0 Tf [(A \\(B\\))] TJ ET';
        foreach ([
            [$base, ['A (B)']],
            ["q\n0.000 0.000 0.000 rg\n/GS1 gs\n".$base."\nQ", ['A (B)']],
            ["BT 36 810 Td ET\n".$base, ['A (B)']],
            ['BT 36 800 Td /F1 8 Tf [(A)] TJ ET BT 45 800 Td /F1 8 Tf [(\\(B\\))] TJ ET', ['A (B)']],
            ['BT 36 800 Td /F1 8 Tf [(A\\\\B)] TJ ET', ['A\\B']],
        ] as [$stream, $lines]) {
            CanonicalPdfContentOracle::verify($stream, $lines);
            $this->addToAssertionCount(1);
        }

        $cases = [
            [$base.' BT 36 700 Td /F1 8 Tf [(X)] TJ ET', ['A (B)']],
            [$base, ['A (B) X']],
            [str_replace('Tf', 'Tf 3 Tr', $base), ['A (B)']],
            [$base."\n% synthetic", ['A (B)']],
            [str_replace('[(A \\(B\\))]', '[<4120284229>]', $base), ['A (B)']],
            [str_replace('A ', '\\101 ', $base), ['A (B)']],
            [str_replace(')] TJ', ') 0] TJ', $base), ['A (B)']],
            ['1 1 1 rg '.$base, ['A (B)']],
            [$base.' 1 2 3 4 re f', ['A (B)']],
            [str_replace('8.0 Tf', '9.0 Tf', $base), ['A (B)']],
            [str_replace('800.000', '900.000', $base), ['A (B)']],
            ['q '.$base, ['A (B)']],
            ['Q '.$base, ['A (B)']],
            [str_replace('A ', '\\n ', $base), ['A (B)']],
            [str_repeat(' ', 65537), ['A']],
            ['BT 36 800 Td ET', ['A']],
            [$base.'x', ['A (B)']],
            [$base, []],
            [str_repeat('q ', 17).$base.str_repeat(' Q', 17), ['A (B)']],
        ];
        foreach ($cases as [$stream, $lines]) {
            try {
                CanonicalPdfContentOracle::verify($stream, $lines);
                self::fail('Unexpected decoded stream accepted.');
            } catch (RuntimeException $error) {
                self::assertStringStartsWith('Unexpected technical PDF content grammar:', $error->getMessage());
            }
        }
    }

    public function test_pdf_line_oracle_does_not_hide_missing_spaces_or_unintended_breaks(): void
    {
        $expected = ['income [known]', '2.00 EUR'];
        self::assertSame($expected, $this->pdfLines("income [known]\n  2.00 EUR\n"));
        foreach (["income [known]\n2.00EUR", "income [known]\n2.0 0 EUR",
            "income [known]\n2.00\nEUR", "income[known]\n2.00 EUR"] as $mutation) {
            self::assertNotSame($expected, $this->pdfLines($mutation));
        }
    }

    public function test_canonical_pdf_extracts_exact_signed_values_and_separate_estimate(): void
    {
        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '200', 'net_expense_minor' => '250',
            'savings_minor' => '-50', 'savings_rate_percent' => ['numerator' => '-5000', 'denominator' => '200']];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-50', 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = $r['selected_month']['actual']['savings_rate_percent'];
        $expected = array_merge($this->expectedPdfHeader('yes', 1), [
            'income [known]', '2.00 EUR', 'net_expense [known]', '2.50 EUR', 'savings [known]', '-0.50 EUR',
            'savings_rate [known]', '(-5000 / 200) %', 'measured_monthly_savings [known]', '(-0.50 / 1) EUR',
            'weighted_savings_rate [known]', '(-5000 / 200) %',
            'declared_estimate [owner_declared_not_measured]', '-0.29 EUR', 'net_worth [unsupported]',
        ]);
        self::assertSame($expected, $this->extractedCanonicalPdf($this->snapshot($r)));
    }

    public function test_canonical_pdf_preserves_unknown_undefined_and_known_zero(): void
    {
        $r = $this->read(false);
        $expected = array_merge($this->expectedPdfHeader('no', 0), [
            'income [unknown]', 'net_expense [unknown]', 'savings [unknown]', 'savings_rate [unknown]',
            'measured_monthly_savings [unknown]', 'weighted_savings_rate [unknown]',
            'declared_estimate [owner_declared_not_measured]', '-0.29 EUR', 'net_worth [unsupported]',
        ]);
        self::assertSame($expected, $this->extractedCanonicalPdf($this->snapshot($r)));

        $r = $this->read();
        $r['selected_month']['actual'] = ['income_minor' => '0', 'net_expense_minor' => '1',
            'savings_minor' => '-1', 'savings_rate_percent' => null];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => '-1', 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = null;
        $r['savings_measurement']['declared_estimate_monthly_minor'] = null;
        $r['savings_measurement']['estimate_basis'] = null;
        $expected = array_merge($this->expectedPdfHeader('yes', 1), [
            'income [known]', '0.00 EUR', 'net_expense [known]', '0.01 EUR', 'savings [known]', '-0.01 EUR',
            'savings_rate [undefined]', 'measured_monthly_savings [known]', '(-0.01 / 1) EUR',
            'weighted_savings_rate [undefined]', 'declared_estimate [not_declared]', 'net_worth [unsupported]',
        ]);
        self::assertSame($expected, $this->extractedCanonicalPdf($this->snapshot($r)));
    }

    public function test_canonical_pdf_extracts_long_rational_tokens_without_truncation(): void
    {
        $r = $this->read();
        $income = '1'.str_repeat('0', 125);
        $expense = '9'.str_repeat('0', 125);
        $saving = '-8'.str_repeat('0', 125);
        $rate = ['numerator' => $saving.'00', 'denominator' => $income];
        $estimate = '-'.str_repeat('7', 128);
        $r['currency'] = $r['selected_month']['currency'] = $r['savings_measurement']['currency'] = 'USD';
        $r['scale'] = $r['selected_month']['scale'] = $r['savings_measurement']['scale'] = 18;
        $r['selected_month']['actual'] = ['income_minor' => $income, 'net_expense_minor' => $expense,
            'savings_minor' => $saving, 'savings_rate_percent' => $rate];
        $r['savings_measurement']['measured_monthly_savings_minor'] = ['numerator' => $saving, 'denominator' => '1'];
        $r['savings_measurement']['weighted_savings_rate_percent'] = $rate;
        $r['savings_measurement']['declared_estimate_monthly_minor'] = $estimate;
        $snapshot = CanonicalDossierSnapshot::fromAuthorizedRead($r, [self::ACCOUNT], '2038-04',
            '2038-03', '2038-04', 2, 'USD', 18);
        // Independently specify each expected 88-byte continuation, including
        // signs, decimal points, currency and the complete ratio denominator.
        $zero = str_repeat('0', 18);
        // 126 minor digits at scale 18 leave 108 integer digits (1 + 107 zeros).
        $negative = '-8'.str_repeat('0', 107).'.'.$zero;
        $incomeDecimal = '1'.str_repeat('0', 107).'.'.$zero;
        $expenseDecimal = '9'.str_repeat('0', 107).'.'.$zero;
        $estimateDecimal = '-'.str_repeat('7', 110).'.'.str_repeat('7', 18);
        // Independent inverse check of the fixture oracle itself, before rendering.
        foreach ([[$income, $incomeDecimal], [$expense, $expenseDecimal],
            [$saving, $negative], [$estimate, $estimateDecimal]] as [$minor, $decimal]) {
            self::assertSame($minor, str_replace('.', '', $decimal));
            self::assertSame(18, strlen(explode('.', $decimal)[1]));
        }
        $percent = '(-8'.str_repeat('0', 127).' / 1'.str_repeat('0', 125).') %';
        $expected = $this->expectedPdfHeader('yes', 1, 'USD; scale: 18');
        foreach ([
            'income [known]' => $incomeDecimal.' USD',
            'net_expense [known]' => $expenseDecimal.' USD',
            'savings [known]' => $negative.' USD',
            'savings_rate [known]' => $percent,
            'measured_monthly_savings [known]' => '('.$negative.' / 1) USD',
            'weighted_savings_rate [known]' => $percent,
            'declared_estimate [owner_declared_not_measured]' => $estimateDecimal.' USD',
        ] as $label => $value) {
            $expected[] = $label;
            for ($offset = 0; $offset < strlen($value); $offset += 88) {
                $expected[] = trim(substr($value, $offset, 88), ' ');
            }
        }
        $expected[] = 'net_worth [unsupported]';
        self::assertSame($expected, $this->extractedCanonicalPdf($snapshot));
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
