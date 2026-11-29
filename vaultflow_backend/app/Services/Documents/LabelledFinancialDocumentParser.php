<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\DocumentParser;
use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use DateTimeImmutable;
use InvalidArgumentException;

/** Strict, labelled Italian document layouts. Missing or conflicting values remain null. */
final class LabelledFinancialDocumentParser implements DocumentParser
{
    public function __construct(private readonly FinancialDocumentType $documentType)
    {
        if (! in_array($documentType, [
            FinancialDocumentType::EmploymentContract, FinancialDocumentType::TaxCertificate,
            FinancialDocumentType::TaxDocument, FinancialDocumentType::LoanDocument,
        ], true)) {
            throw new InvalidArgumentException('Unsupported parser type.');
        }
    }

    public function id(): string { return $this->type()->value.'_it_labelled'; }
    public function version(): string { return '0.1.0'; }
    public function type(): FinancialDocumentType { return $this->documentType; }

    public function supports(PdfExtraction $document): bool
    {
        return $document->pagesWithoutText() === []
            && (new DocumentTypeDetector())->detect($document->text())->type === $this->type();
    }

    /** @return array<string,array{string,string,bool}> label, normalization, required */
    private function schema(): array
    {
        return match ($this->type()) {
            FinancialDocumentType::EmploymentContract => [
                'employer' => ['datore di lavoro', 'text', true],
                'start_date' => ['data (?:inizio|assunzione|decorrenza)', 'date', true],
                'end_date' => ['data fine contratto', 'date', false],
                'contract_kind' => ['tipo contratto', 'contract', true],
                'gross_annual_minor' => ['ral|retribuzione annua lorda', 'money', false],
                'gross_monthly_minor' => ['retribuzione mensile lorda', 'money', false],
                'weekly_hours' => ['ore settimanali', 'hours', false],
            ],
            FinancialDocumentType::TaxCertificate => [
                'tax_year' => ['anno d.imposta|periodo d.imposta', 'year', true],
                'employment_income_minor' => ['redditi da lavoro dipendente', 'money', true],
                'withholding_minor' => ['ritenute irpef', 'money', false],
                'regional_surcharge_minor' => ['addizionale regionale', 'money', false],
                'municipal_surcharge_minor' => ['addizionale comunale', 'money', false],
            ],
            FinancialDocumentType::TaxDocument => [
                'tax_year' => ['anno d.imposta|periodo d.imposta', 'year', true],
                'total_income_minor' => ['reddito complessivo', 'money', true],
                'net_tax_minor' => ['imposta netta', 'money', false],
                'tax_credit_minor' => ['credito d.imposta', 'money', false],
                'tax_due_minor' => ['imposta da versare', 'money', false],
            ],
            FinancialDocumentType::LoanDocument => [
                'principal_minor' => ['capitale finanziato|importo finanziato', 'money', true],
                'installment_minor' => ['importo rata', 'money', true],
                'duration_months' => ['durata in mesi|durata \(mesi\)', 'months', true],
                'nominal_rate_bps' => ['tan', 'rate', false],
                'effective_rate_bps' => ['taeg', 'rate', false],
                'start_date' => ['data decorrenza', 'date', false],
                'end_date' => ['data scadenza', 'date', false],
            ],
            default => throw new InvalidArgumentException('Unsupported parser type.'),
        };
    }

    public function parse(PdfExtraction $document): DocumentParseResult
    {
        if (! $this->supports($document)) {
            throw new InvalidArgumentException('Unsupported labelled document.');
        }
        $fields = [];
        $evidence = [];
        $warnings = ['manual_review_required'];
        foreach ($this->schema() as $field => [$label, $kind, $required]) {
            $values = [];
            $invalid = false;
            foreach ($document->pages as $index => $page) {
                preg_match_all('~^[\h]*(?:'.$label.')[\h]*:[\h]*([^\r\n]+)$~imu', $page, $matches);
                foreach ($matches[1] as $raw) {
                    $value = $this->normalize(trim($raw), $kind);
                    if ($value === null) {
                        $invalid = true;
                        continue;
                    }
                    $values[(string) $value]['value'] = $value;
                    $values[(string) $value]['pages'][] = $index + 1;
                }
            }
            $fields[$field] = null;
            if (! $invalid && count($values) === 1) {
                $entry = reset($values);
                $fields[$field] = $entry['value'];
                $evidence[$field] = array_values(array_unique($entry['pages']));
            } elseif ($required || $invalid || count($values) > 1) {
                $warnings[] = $field.'_missing_or_ambiguous';
            }
        }
        if (isset($fields['start_date'], $fields['end_date']) && $fields['start_date'] > $fields['end_date']) {
            $warnings[] = 'invalid_date_range';
        }
        if ($this->type() === FinancialDocumentType::EmploymentContract
            && $fields['contract_kind'] === 'fixed_term' && $fields['end_date'] === null) {
            $warnings[] = 'fixed_term_end_date_missing';
        }
        if ($this->type() === FinancialDocumentType::LoanDocument
            && (($fields['principal_minor'] !== null && $fields['principal_minor'] <= 0)
                || ($fields['installment_minor'] !== null && $fields['installment_minor'] <= 0))) {
            $warnings[] = 'invalid_loan_amount';
        }

        return new DocumentParseResult($this->type(), $this->id(), $this->version(), $fields, $warnings, $evidence);
    }

    private function normalize(string $raw, string $kind): string|int|null
    {
        try {
            return match ($kind) {
                'money' => ExactMoney::parse($raw, ','),
                'rate' => preg_match('/^[0-9]{1,3},[0-9]{2}\h*%$/D', $raw)
                    ? ExactMoney::parse(trim(substr($raw, 0, -1)), ',') : null,
                'date' => $this->date($raw),
                'year' => preg_match('/^[1-9][0-9]{3}$/D', $raw) ? (int) $raw : null,
                'months' => preg_match('/^[1-9][0-9]{0,2}$/D', $raw) && (int) $raw <= 600 ? (int) $raw : null,
                'hours' => preg_match('/^[0-9]{1,2}(?:,[0-9]{2})?$/D', $raw) && ExactMoney::parse($raw, ',') <= 8000
                    ? str_replace(',', '.', $raw) : null,
                'text' => $raw !== '' && mb_strlen($raw) <= 200 ? $raw : null,
                'contract' => match (mb_strtolower($raw)) {
                    'tempo indeterminato' => 'permanent',
                    'tempo determinato' => 'fixed_term',
                    'apprendistato' => 'apprenticeship',
                    default => null,
                },
                default => null,
            };
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function date(string $raw): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!d/m/Y', $raw);
        return $date !== false && $date->format('d/m/Y') === $raw && $date->format('Y') !== '0000'
            ? $date->format('Y-m-d') : null;
    }
}
