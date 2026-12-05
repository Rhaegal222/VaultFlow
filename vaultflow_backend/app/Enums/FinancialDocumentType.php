<?php

declare(strict_types=1);

namespace App\Enums;

enum FinancialDocumentType: string
{
    case Payslip = 'payslip';
    case BankStatement = 'bank_statement';
    case BrokerStatement = 'broker_statement';
    case EmploymentContract = 'employment_contract';
    case TaxCertificate = 'tax_certificate';
    case TaxDocument = 'tax_document';
    case LoanDocument = 'loan_document';
    case MedicalCertificate = 'medical_certificate';
    case Unknown = 'unknown';
}
