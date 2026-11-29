<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\DocumentClassification;
use App\Enums\FinancialDocumentType;

final class DocumentTypeDetector
{
    /**
     * Classify extracted text, not the filename or unparsed binary bytes.
     * Confidence is heuristic, not a calibrated probability.
     */
    public function detect(string $text): DocumentClassification
    {
        if (strlen($text) > 1024 * 1024 || ! mb_check_encoding($text, 'UTF-8')) {
            return new DocumentClassification(FinancialDocumentType::Unknown, 'none', [], true);
        }

        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';
        $rules = [
            'payslip' => ['/(cedolino|busta paga|prospetto paga)/u', '/(netto|retribuzione|trattenute)/u'],
            'bank_statement' => ['/(estratto conto|conto corrente)/u', '/(saldo iniziale|saldo finale|data valuta)/u'],
            'broker_statement' => ['/(estratto conto|rendiconto|statement)/u', '/(isin|strumenti finanziari|deposito titoli|trade republic)/u'],
            'employment_contract' => ['/(contratto di lavoro|lettera di assunzione)/u', '/(mansione|inquadramento|orario di lavoro|data (?:assunzione|inizio|decorrenza)\s*:|tipo contratto\s*:)/u'],
            'tax_certificate' => ['/(certificazione unica)/u', '/(sostituto d.imposta|redditi|ritenute)/u'],
            'tax_document' => ['/(modello 730|modello redditi|dichiarazione dei redditi)/u', '/(imposta|reddito|detrazioni)/u'],
            'medical_certificate' => ['/(certificato (medico|di malattia)|attestato di malattia)/u', '/(prognosi|assenza|inabilità|malattia|protocollo)/u'],
            'loan_document' => ['/(contratto di finanziamento|contratto di mutuo|piano di ammortamento)/u', '/(capitale|rata|tasso)/u'],
        ];
        $matches = [];
        foreach ($rules as $type => [$heading, $signal]) {
            if (preg_match($heading, $text) === 1 && preg_match($signal, $text) === 1) {
                $matches[] = $type;
            }
        }

        // A broker cash statement can contain ordinary bank balance labels.
        // Resolve only when exactly one known issuer is explicitly identified;
        // documents with conflicting issuers or unrelated document types remain ambiguous.
        $broker = preg_match('/\btrade republic\b/u', $text) === 1;
        $bank = preg_match('/\bbancoposta\b/u', $text) === 1;
        if ($broker && ! $bank && $matches === ['bank_statement', 'broker_statement']) {
            $matches = ['broker_statement'];
        }

        if (count($matches) !== 1) {
            return new DocumentClassification(FinancialDocumentType::Unknown, 'none', $matches, true);
        }

        return new DocumentClassification(FinancialDocumentType::from($matches[0]), 'heuristic', $matches, true);
    }
}
