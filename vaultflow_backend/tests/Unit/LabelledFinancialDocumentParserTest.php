<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use App\Services\Documents\LabelledFinancialDocumentParser;
use PHPUnit\Framework\TestCase;

final class LabelledFinancialDocumentParserTest extends TestCase
{
    public function test_employment_contract_preserves_optional_unknowns(): void
    {
        $result = (new LabelledFinancialDocumentParser(FinancialDocumentType::EmploymentContract))
            ->parse(new PdfExtraction(["Contratto di lavoro\nMansione: Synthetic role\nDatore di lavoro: Synthetic Employer\nData inizio: 01/01/2032\nTipo contratto: tempo indeterminato\nRAL: 12.345,67"]));
        $this->assertSame(1234567, $result->fields['gross_annual_minor']);
        $this->assertNull($result->fields['end_date']);
        $this->assertSame(['manual_review_required'], $result->warnings);
    }

    public function test_tax_certificate_keeps_tax_year_and_income(): void
    {
        $result = (new LabelledFinancialDocumentParser(FinancialDocumentType::TaxCertificate))
            ->parse(new PdfExtraction(["Certificazione Unica\nAnno d'imposta: 2032\nRedditi da lavoro dipendente: 123,45\nRitenute IRPEF: 0,00"]));
        $this->assertSame(2032, $result->fields['tax_year']);
        $this->assertSame(12345, $result->fields['employment_income_minor']);
        $this->assertSame(0, $result->fields['withholding_minor']);
    }

    public function test_tax_document_conflicting_amount_is_not_selected(): void
    {
        $result = (new LabelledFinancialDocumentParser(FinancialDocumentType::TaxDocument))
            ->parse(new PdfExtraction(["Modello 730\nAnno d'imposta: 2032\nReddito complessivo: 100,00", "Reddito complessivo: 200,00"]));
        $this->assertNull($result->fields['total_income_minor']);
        $this->assertContains('total_income_minor_missing_or_ambiguous', $result->warnings);
    }

    public function test_loan_rates_are_exact_basis_points(): void
    {
        $result = (new LabelledFinancialDocumentParser(FinancialDocumentType::LoanDocument))
            ->parse(new PdfExtraction(["Contratto di finanziamento\nCapitale finanziato: 1.234,56\nImporto rata: 12,34\nDurata in mesi: 120\nTAN: 3,21 %\nTAEG: 4,56 %"]));
        $this->assertSame(321, $result->fields['nominal_rate_bps']);
        $this->assertSame(456, $result->fields['effective_rate_bps']);
        $this->assertSame(120, $result->fields['duration_months']);
        $this->assertSame(['manual_review_required'], $result->warnings);
    }

    public function test_invalid_contract_dates_require_review(): void
    {
        $result = (new LabelledFinancialDocumentParser(FinancialDocumentType::EmploymentContract))
            ->parse(new PdfExtraction(["Contratto di lavoro\nMansione: Synthetic role\nDatore di lavoro: Synthetic Employer\nData inizio: 01/03/2032\nData fine contratto: 01/02/2032\nTipo contratto: tempo determinato"]));
        $this->assertContains('invalid_date_range', $result->warnings);
    }
}
