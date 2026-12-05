<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use App\Services\Documents\DocumentParserRegistry;
use App\Services\Documents\MedicalCertificateParser;
use PHPUnit\Framework\TestCase;

class MedicalCertificateParserTest extends TestCase
{
    public function test_registry_selects_medical_adapter_and_minimizes_extraction(): void
    {
        $registry = new DocumentParserRegistry();
        $registry->register(new MedicalCertificateParser());
        $document = new PdfExtraction(['Certificato medico - inizio malattia: 01/02/2031', 'Prognosi fino al: 03/02/2031. Diagnosi: synthetic private text']);
        $parser = $registry->select(FinancialDocumentType::MedicalCertificate, $document);
        $this->assertNotNull($parser);
        $result = $parser->parse($document);
        $this->assertSame(['absence_start' => '2031-02-01', 'absence_end' => '2031-02-03'], $result->fields);
        $this->assertSame(['absence_start' => [1], 'absence_end' => [2]], $result->evidencePages);
        $this->assertContains('manual_review_required', $result->warnings);
    }

    public function test_missing_invalid_or_conflicting_dates_are_not_invented(): void
    {
        $parser = new MedicalCertificateParser();
        $result = $parser->parse(new PdfExtraction(['Certificato medico - inizio malattia: 31/02/2031', 'Prognosi fino al: 03/03/2031. Prognosi fino al: 04/03/2031']));
        $this->assertNull($result->fields['absence_start']);
        $this->assertNull($result->fields['absence_end']);
    }

    public function test_registry_does_not_select_parser_if_a_page_needs_ocr(): void
    {
        $registry = new DocumentParserRegistry();
        $registry->register(new MedicalCertificateParser());
        $this->assertNull($registry->select(FinancialDocumentType::MedicalCertificate, new PdfExtraction(['Certificato medico di malattia', ''])));
    }
}
