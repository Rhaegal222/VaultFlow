<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\PdfExtraction;
use InvalidArgumentException;

/**
 * Diagnostic, deliberately narrow D29-C source candidate.
 *
 * Only a literal page marker in an original single-page delimited text
 * statement is considered. No PDF layout, OCR, manual correction or
 * monetary row is classified here. Caller-supplied bytes/digest do not
 * establish issuer authenticity, ownership or reviewer authority.
 */
final class StatementSupplementalTextSourceV1
{
    public function inspect(string $bytes, string $expectedContentHash, string $mime,
        string $parserId, string $parserVersion, int $page, int $row): ?array
    {
        $parser = new BancoPostaStatementParser();
        if ($mime !== 'text/plain' || $parserId !== $parser->id()
            || $parserVersion !== $parser->version() || $page !== 1 || $row !== 3
            || strlen($bytes) < 1 || strlen($bytes) > 1024 * 1024
            || ! mb_check_encoding($bytes, 'UTF-8')
            || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $bytes)
            || ! preg_match('/^[0-9a-f]{64}$/D', $expectedContentHash)
            || ! hash_equals($expectedContentHash, hash('sha256', $bytes))) {
            return null;
        }
        // Use the same line splitting as the actual delimited parser.
        $lines = preg_split('/\R/u', $bytes);
        if ($lines === false || count($lines) < 4 || count($lines) > 20000
            || $lines[0] !== 'BancoPosta' || $lines[1] !== 'Estratto conto'
            || $lines[2] !== 'Pagina 1') {
            return null;
        }
        $markers = 0;
        foreach ($lines as $line) {
            if (preg_match('/^(?:Pagina|Page)\s+\d+$/iu', trim($line))) {
                ++$markers;
            }
        }
        if ($markers !== 1
            || ! preg_match('/^\s*(?:\d{2}\/\d{2}\/\d{4}|\d{4}-\d{2}-\d{2})\s*\|/m', $bytes)) {
            return null;
        }
        try {
            $statement = $parser->parseStatement(new PdfExtraction([$bytes]));
            if ($statement->movements === [] || ! (new StatementValidator())->validate($statement)->balances()) {
                return null;
            }
        } catch (InvalidArgumentException) {
            return null;
        }
        foreach ($statement->movements as $movement) {
            if ($movement->page !== 1 || $movement->row <= 3 || $movement->sourceRows !== []) {
                return null;
            }
        }

        // Separate structural item identity, not a statement_import_rows ID.
        // Never return the raw source text or permit a posting disposition.
        $digest = hash('sha256', json_encode([1, 'd29c_literal_page_marker',
            $expectedContentHash, $parserId, $parserVersion, $page, $row,
            hash('sha256', $lines[2])], JSON_THROW_ON_ERROR));

        return [
            'contract' => 'd29c_supplemental_text_candidate_v1',
            'source_kind' => 'literal_page_marker',
            'source_page' => $page,
            'source_row' => $row,
            'document_content_hash' => $expectedContentHash,
            'parser_id' => $parserId,
            'parser_version' => $parserVersion,
            'source_item_digest' => $digest,
            'reviewer_id' => null,
            'booked_row_id' => null,
            'classification_authority' => false,
            'activation_authority' => false,
            'posting_authority' => false,
        ];
    }
}
