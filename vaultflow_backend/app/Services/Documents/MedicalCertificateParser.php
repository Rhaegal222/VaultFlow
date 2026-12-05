<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\DocumentParser;
use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use DateTimeImmutable;

final class MedicalCertificateParser implements DocumentParser
{
    public function id(): string { return 'medical_certificate_it'; }

    public function version(): string { return '1.0.0'; }

    public function type(): FinancialDocumentType { return FinancialDocumentType::MedicalCertificate; }

    public function supports(PdfExtraction $document): bool
    {
        return (new DocumentTypeDetector())->detect($document->text())->type === $this->type();
    }

    public function parse(PdfExtraction $document): DocumentParseResult
    {
        // Only administrative absence dates, never diagnosis, clinician or patient identifiers.
        $fields = ['absence_start' => null, 'absence_end' => null];
        $evidence = [];
        $warnings = ['manual_review_required'];
        $labels = [
            'absence_start' => 'inizio (?:malattia|prognosi|assenza)|malattia dal',
            'absence_end' => 'fine (?:malattia|prognosi|assenza)|prognosi fino al',
        ];
        foreach ($labels as $field => $label) {
            $values = [];
            $invalid = false;
            foreach ($document->pages as $index => $page) {
                preg_match_all('~(?:'.$label.')\s*[:]?\s*(\d{2}/\d{2}/\d{4})(?!\d)~iu', $page, $matches);
                foreach ($matches[1] as $raw) {
                    $date = DateTimeImmutable::createFromFormat('!d/m/Y', $raw);
                    if ($date === false || $date->format('d/m/Y') !== $raw) {
                        $invalid = true;
                        continue;
                    }
                    $values[$date->format('Y-m-d')][] = $index + 1;
                }
            }
            if (! $invalid && count($values) === 1) {
                $fields[$field] = array_key_first($values);
                $evidence[$field] = array_values(array_unique(reset($values)));
            } else {
                $warnings[] = $field.'_missing_or_ambiguous';
            }
        }
        if ($fields['absence_start'] !== null && $fields['absence_end'] !== null && $fields['absence_start'] > $fields['absence_end']) {
            $warnings[] = 'invalid_absence_period';
        }

        return new DocumentParseResult($this->type(), $this->id(), $this->version(), $fields, $warnings, $evidence);
    }
}
