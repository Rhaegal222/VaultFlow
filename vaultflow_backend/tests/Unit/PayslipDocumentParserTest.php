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
    public function test_extended_fields_preserve_units_zero_and_annual_scope(): void
    {
        $document = new PdfExtraction(["Busta paga\nCompetenza: 12/2035\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: tredicesima\nRetribuzione lorda: 100,00\nNetto a pagare: 80,00\nOre lavorate: 12,50\nOre straordinarie: 0,00\nFerie residue giorni: 2,25\nProgressivo lordo: 1.200,00",
            "Addizionale regionale: 3,00\nTFR accantonato complessivo: 50,00"]);
        $result = (new PayslipDocumentParser())->parse($document);
        $this->assertSame('thirteenth', $result->fields['payment_kind']);
        $this->assertSame('12.5', $result->fields['worked_hours']);
        $this->assertSame('0', $result->fields['overtime_hours']);
        $this->assertSame('2.25', $result->fields['holiday_remaining_days']);
        $this->assertNull($result->fields['holiday_remaining_hours']);
        $this->assertSame(120000, $result->fields['annual_gross_minor']);
        $this->assertSame(300, $result->fields['regional_tax_minor']);
        $this->assertSame([2], $result->evidencePages['regional_tax_minor']);
        $this->assertSame('unverified', $result->fields['verification_state']);
    }

    public function test_conflicting_or_malformed_optional_quantities_are_not_invented(): void
    {
        $result = (new PayslipDocumentParser())->parse(new PdfExtraction([
            "Cedolino\nNetto a pagare: 10,00\nOre lavorate: 12,50\nOre lavorate: 13,50\nGiorni malattia: -2\nFerie residue ore: 3,5"
        ]));
        $this->assertNull($result->fields['worked_hours']);
        $this->assertNull($result->fields['sickness_days']);
        $this->assertSame('3.5', $result->fields['holiday_remaining_hours']);
        $this->assertContains('worked_hours_missing_or_ambiguous', $result->warnings);
        $this->assertContains('sickness_days_missing_or_ambiguous', $result->warnings);
    }
}
