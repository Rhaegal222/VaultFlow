<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\FinancialDocumentType;
use App\Services\Documents\DocumentTypeDetector;
use PHPUnit\Framework\TestCase;

class DocumentTypeDetectorTest extends TestCase
{
    public function test_payslip_is_a_candidate_not_verified_data(): void
    {
        $result = (new DocumentTypeDetector())->detect("CEDOLINO\nRetribuzione e trattenute");
        $this->assertSame(FinancialDocumentType::Payslip, $result->type);
        $this->assertTrue($result->requiresReview);
    }

    public function test_ambiguous_document_stays_unknown(): void
    {
        $result = (new DocumentTypeDetector())->detect('Estratto conto saldo finale ISIN strumenti finanziari');
        $this->assertSame(FinancialDocumentType::Unknown, $result->type);
        $this->assertCount(2, $result->candidates);
    }

    public function test_unrecognized_or_invalid_text_stays_unknown(): void
    {
        $detector = new DocumentTypeDetector();
        $this->assertSame(FinancialDocumentType::Unknown, $detector->detect('Generic note')->type);
        $this->assertSame(FinancialDocumentType::Unknown, $detector->detect("\xff")->type);
    }
    public function test_broker_cash_statement_with_balances_is_not_mistaken_for_bank(): void
    {
        $result = (new DocumentTypeDetector())->detect("Trade Republic\nEstratto conto\nSaldo iniziale: 10,00\nSaldo finale: 9,00");
        $this->assertSame(FinancialDocumentType::BrokerStatement, $result->type);
        $this->assertTrue($result->requiresReview);
    }

    public function test_bancoposta_statement_is_bank(): void
    {
        $result = (new DocumentTypeDetector())->detect("BancoPosta\nEstratto conto\nSaldo finale: 9,00");
        $this->assertSame(FinancialDocumentType::BankStatement, $result->type);
    }

    public function test_conflicting_issuers_remain_ambiguous(): void
    {
        $result = (new DocumentTypeDetector())->detect("BancoPosta\nTrade Republic\nEstratto conto\nSaldo finale: 9,00");
        $this->assertSame(FinancialDocumentType::Unknown, $result->type);
    }
    public function test_explicit_contract_fields_are_recognized_without_job_title(): void
    {
        $result = (new DocumentTypeDetector())->detect("Contratto di lavoro\nDatore di lavoro: Synthetic Employer\nData assunzione: 01/02/2035\nTipo contratto: tempo determinato");
        $this->assertSame(FinancialDocumentType::EmploymentContract, $result->type);
        $this->assertTrue($result->requiresReview);
    }

    public function test_contract_signals_without_heading_do_not_classify(): void
    {
        $result = (new DocumentTypeDetector())->detect("Synthetic note\nData assunzione: 01/02/2035\nTipo contratto: tempo determinato");
        $this->assertSame(FinancialDocumentType::Unknown, $result->type);
    }
}
