<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Reconciliation\StatementNonPostingEvidenceReceiptV1 as Receipt;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StatementNonPostingEvidenceReceiptV1Test extends TestCase
{
    private function fixture(): array
    {
        $id = static fn (int $n): string => sprintf('b0000000-0000-4000-8000-%012d', $n);
        return [
            'version' => 1, 'receipt_id' => $id(1), 'command_id' => $id(2),
            'owner_id' => 11, 'asset_id' => $id(3), 'document_id' => $id(4),
            'extraction_id' => $id(5), 'revision' => 2, 'document_review_id' => $id(6),
            'import_id' => $id(7), 'row_id' => $id(8), 'revision_review_id' => $id(9),
            'source_page' => 1, 'source_row' => 3, 'source_item_digest' => str_repeat('a', 64),
            'extraction_payload_digest' => str_repeat('b', 64), 'document_review_digest' => str_repeat('c', 64),
            'import_payload_digest' => str_repeat('d', 64), 'revision_review_digest' => str_repeat('e', 64),
            'parser_id' => 'synthetic-parser', 'parser_version' => 'v1', 'schema_version' => 'v1',
            'classification_basis' => 'supplemental_source_information', 'evidence_id' => $id(10),
            'reviewer_id' => 12, 'reason' => 'Synthetic supplemental item',
            'recorded_at' => '2043-02-01T10:20:30.123456Z',
        ];
    }

    public function test_canonical_receipt_and_reference_are_order_independent(): void
    {
        $expected = $this->fixture();
        $reordered = array_reverse($expected, true);
        $reordered['reason'] = ' '.$expected['reason'].' ';
        self::assertSame($expected, Receipt::canonical($reordered));
        $digest = hash('sha256', json_encode([1, 'statement_nonposting_evidence_receipt', $expected], JSON_THROW_ON_ERROR));
        self::assertSame($digest, Receipt::digest($reordered));
        self::assertSame(['row_id' => $expected['row_id'], 'receipt_id' => $expected['receipt_id'],
            'receipt_digest' => $digest], Receipt::reference($reordered));
    }

    public function test_identity_review_source_and_chronology_pins_change_digest(): void
    {
        $receipt = $this->fixture();
        $digest = Receipt::digest($receipt);
        foreach ([
            'owner_id' => 13, 'reviewer_id' => 14, 'revision' => 3, 'source_page' => 2, 'source_row' => 4,
            'row_id' => 'b0000000-0000-4000-8000-000000000099',
            'document_review_id' => 'b0000000-0000-4000-8000-000000000098',
            'source_item_digest' => str_repeat('f', 64), 'document_review_digest' => str_repeat('f', 64),
            'extraction_payload_digest' => str_repeat('f', 64), 'import_payload_digest' => str_repeat('f', 64),
            'revision_review_digest' => str_repeat('f', 64), 'parser_version' => 'v2',
            'schema_version' => 'v2', 'reason' => 'Different synthetic rationale',
            'recorded_at' => '2043-02-01T10:20:30.123457Z',
        ] as $field => $value) {
            self::assertNotSame($digest, Receipt::digest(array_replace($receipt, [$field => $value])));
        }
    }

    public function test_malformed_and_untyped_receipts_fail_closed(): void
    {
        $receipt = $this->fixture();
        $invalid = [
            array_diff_key($receipt, ['evidence_id' => true]),
            $receipt + ['posting_authority' => true],
            $receipt + ['provenance_verified' => true],
        ];
        foreach ([
            ['version', '1'], ['version', 2], ['owner_id', '11'], ['reviewer_id', 0],
            ['source_page', 0], ['source_row', -1], ['revision', 0],
            ['classification_basis', 'zero_amount'], ['classification_basis', 'missing_posting'],
            ['classification_basis', 'free_text'], ['classification_basis', 'duplicate'],
            ['classification_basis', 'booked_movement'], ['evidence_id', 'https://example.invalid/evidence'],
            ['row_id', '00000000-0000-0000-0000-000000000000'], ['row_id', strtoupper($receipt['row_id'])],
            ['source_item_digest', str_repeat('A', 64)], ['import_payload_digest', null],
            ['parser_id', ''], ['parser_version', str_repeat('v', 129)], ['schema_version', 'v 1'],
            ['reason', ' '], ['reason', "\xff"], ['reason', "synthetic\nreason"],
            ['reason', str_repeat('é', 1001)], ['recorded_at', '2043-02-30T10:20:30.123456Z'],
            ['recorded_at', '2043-02-01T10:20:30Z'], ['recorded_at', '2043-02-01T10:20:30.123456+00:00'],
            ['recorded_at', '2043-02-01T24:00:00.123456Z'],
        ] as [$field, $value]) {
            $invalid[] = array_replace($receipt, [$field => $value]);
        }
        foreach ($invalid as $input) {
            try {
                Receipt::digest($input);
                self::fail('Malformed receipt accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }
}
