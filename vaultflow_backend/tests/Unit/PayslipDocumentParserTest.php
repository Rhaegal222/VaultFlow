<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Services\Documents\PayslipDocumentParser;
use PHPUnit\Framework\TestCase;

class PayslipDocumentParserTest extends TestCase
{
    public function test_explicit_values_remain_separate_from_computed_net(): void
    {
        $document = new PdfExtraction(["Busta paga\nCompetenza: 02/2032\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 123,00\nTotale trattenute: 20,00\nRettifiche nette: 1,00\nNetto a pagare: 104,00"]);
        $result = (new PayslipDocumentParser())->parse($document);
        $this->assertSame('2032-02', $result->fields['period']);
        $this->assertSame(10400, $result->fields['net_minor']);
        $this->assertSame(10400, $result->fields['computed_net_minor']);
        $this->assertContains('manual_review_required', $result->warnings);
        $this->assertSame([1], $result->evidencePages['net_minor']);
    }

    public function test_missing_and_conflicting_fields_remain_null(): void
    {
        $document = new PdfExtraction(["Busta paga\nNetto a pagare: 20,00\nNetto a pagare: 21,00"]);
        $result = (new PayslipDocumentParser())->parse($document);
        $this->assertNull($result->fields['net_minor']);
        $this->assertNull($result->fields['gross_minor']);
        $this->assertNull($result->fields['period']);
        $this->assertNull($result->fields['computed_net_minor']);
    }

    public function test_explicit_zero_is_preserved_and_mismatch_is_reported(): void
    {
        $document = new PdfExtraction(["Cedolino\nRetribuzione lorda: 100,00\nTotale trattenute: 10,00\nRettifiche nette: 0,00\nNetto a pagare: 80,00"]);
        $result = (new PayslipDocumentParser())->parse($document);
        $this->assertSame(0, $result->fields['adjustments_minor']);
        $this->assertSame(9000, $result->fields['computed_net_minor']);
        $this->assertContains('net_mismatch', $result->warnings);
    }
}
