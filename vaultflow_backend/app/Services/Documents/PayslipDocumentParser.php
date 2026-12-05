<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\DocumentParser;
use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use InvalidArgumentException;

final class PayslipDocumentParser implements DocumentParser
{
    public function id(): string { return 'payslip_it_labelled'; }
    public function version(): string { return '0.2.0'; }
    public function type(): FinancialDocumentType { return FinancialDocumentType::Payslip; }

    public function supports(PdfExtraction $document): bool
    {
        return $document->pagesWithoutText() === []
            && (new DocumentTypeDetector())->detect($document->text())->type === $this->type();
    }

    public function parse(PdfExtraction $document): DocumentParseResult
    {
        if (! $this->supports($document)) {
            throw new InvalidArgumentException('Unsupported payslip.');
        }
        // Only explicit labelled values. Do not infer missing data or compute net
        // from an incomplete list of deductions. No provider or database writes.
        $labels = [
            'gross_minor' => 'retribuzione lorda|totale lordo',
            'net_minor' => 'netto in busta|netto a pagare',
            'inps_minor' => 'contributi inps',
            'irpef_minor' => 'ritenute irpef',
            'tfr_minor' => 'tfr maturato',
            'adjustments_minor' => 'rettifiche nette',
            'total_deductions_minor' => 'totale trattenute',
            'regional_tax_minor' => 'addizionale regionale',
            'municipal_tax_minor' => 'addizionale comunale',
            'taxable_income_minor' => 'imponibile fiscale',
            'social_security_base_minor' => 'imponibile previdenziale',
            'tax_credit_minor' => 'detrazioni fiscali',
            'overtime_pay_minor' => 'compenso straordinari',
            'bonus_minor' => 'premio|premi',
            'sickness_pay_minor' => 'indennità malattia',
            'annual_gross_minor' => 'progressivo lordo',
            'annual_taxable_minor' => 'progressivo imponibile fiscale',
            'annual_irpef_minor' => 'progressivo irpef',
            'annual_inps_minor' => 'progressivo inps',
            'annual_net_minor' => 'progressivo netto',
            'accumulated_tfr_minor' => 'tfr accantonato complessivo',
        ];
        $fields = ['period' => null, 'employer' => null, 'payment_kind' => null];
        $evidence = [];
        $warnings = ['manual_review_required'];
        foreach ($labels as $field => $label) {
            $fields[$field] = $this->field($document, $field, $label, static function (string $raw): ?int {
                try {
                    return ExactMoney::parse($raw, ',');
                } catch (InvalidArgumentException) {
                    return null;
                }
            }, $evidence, $warnings, in_array($field, ['gross_minor', 'net_minor'], true));
        }
        // Hours and days remain decimal strings, with explicit units. Never
        // convert days to hours using an assumed contract or schedule.
        $quantities = [
            'worked_hours' => 'ore lavorate',
            'paid_hours' => 'ore retribuite',
            'overtime_hours' => 'ore straordinarie',
            'sickness_hours' => 'ore malattia',
            'sickness_days' => 'giorni malattia',
            'holiday_accrued_hours' => 'ferie maturate ore',
            'holiday_used_hours' => 'ferie godute ore',
            'holiday_remaining_hours' => 'ferie residue ore',
            'holiday_remaining_days' => 'ferie residue giorni',
            'leave_accrued_hours' => 'permessi maturati ore',
            'leave_used_hours' => 'permessi goduti ore',
            'leave_remaining_hours' => 'permessi residui ore',
            'rol_remaining_hours' => 'rol residui ore',
        ];
        foreach ($quantities as $field => $label) {
            $fields[$field] = $this->field($document, $field, $label, static function (string $raw): ?string {
                if (! preg_match('/^(0|[1-9][0-9]{0,4})(?:,([0-9]{1,4}))?$/D', $raw, $m)) {
                    return null;
                }
                $fraction = rtrim($m[2] ?? '', '0');
                return $m[1].($fraction === '' ? '' : '.'.$fraction);
            }, $evidence, $warnings, false);
        }
        $fields['period'] = $this->field($document, 'period', 'periodo di competenza|competenza', static function (string $raw): ?string {
            if (! preg_match('~^(0[1-9]|1[0-2])/([1-9][0-9]{3})$~D', $raw, $m)) {
                return null;
            }
            return $m[2].'-'.$m[1];
        }, $evidence, $warnings);
        $fields['employer'] = $this->field($document, 'employer', 'datore di lavoro', static fn (string $raw): ?string =>
            $raw !== '' && mb_strlen($raw) <= 200 ? $raw : null, $evidence, $warnings);
        $fields['payment_kind'] = $this->field($document, 'payment_kind', 'tipo retribuzione', static function (string $raw): ?string {
            return match (mb_strtolower($raw)) {
                'ordinaria' => 'regular',
                'tredicesima' => 'thirteenth',
                'quattordicesima' => 'fourteenth',
                'conguaglio' => 'adjustment',
                default => null,
            };
        }, $evidence, $warnings);
        $computed = null;
        if ($fields['gross_minor'] !== null && $fields['total_deductions_minor'] !== null && $fields['adjustments_minor'] !== null) {
            $computed = $fields['gross_minor'] - $fields['total_deductions_minor'] + $fields['adjustments_minor'];
            if ($fields['net_minor'] !== null && $computed !== $fields['net_minor']) {
                $warnings[] = 'net_mismatch';
            }
        }
        $fields['computed_net_minor'] = $computed;
        $fields['verification_state'] = 'unverified';

        return new DocumentParseResult($this->type(), $this->id(), $this->version(), $fields, $warnings, $evidence);
    }

    private function field(PdfExtraction $document, string $field, string $label, callable $normalize, array &$evidence, array &$warnings, bool $required = true): mixed
    {
        $values = [];
        $invalid = false;
        foreach ($document->pages as $index => $page) {
            preg_match_all('~^[\h]*(?:'.$label.')[\h]*:[\h]*([^\r\n]+)$~imu', $page, $matches);
            foreach ($matches[1] as $raw) {
                $value = $normalize(trim($raw));
                if ($value === null) {
                    $invalid = true;
                    continue;
                }
                $values[(string) $value]['value'] = $value;
                $values[(string) $value]['pages'][] = $index + 1;
            }
        }
        if ($invalid || count($values) !== 1) {
            if ($required || $invalid || count($values) > 1) {
                $warnings[] = $field.'_missing_or_ambiguous';
            }
            return null;
        }
        $entry = reset($values);
        $evidence[$field] = array_values(array_unique($entry['pages']));
        return $entry['value'];
    }
}
