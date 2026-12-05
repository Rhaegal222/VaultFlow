<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\BancoPostaStatementParser;
use App\Services\Documents\StatementSupplementalTextSourceV1;
use PHPUnit\Framework\TestCase;

final class StatementSupplementalTextSourceV1Test extends TestCase
{
    private function fixture(): string
    {
        return "BancoPosta\nEstratto conto\nPagina 1\nPeriodo: 01/06/2044 - 30/06/2044\nValuta: EUR\nSaldo iniziale: 27,00\nSaldo finale: 21,00\nTotale entrate: 0,00\nTotale uscite: 6,00\n04/06/2044|04/06/2044|Synthetic debit|6,00|";
    }

    private function inspect(string $bytes, int $page = 1, int $row = 3, ?string $hash = null,
        string $mime = 'text/plain', ?string $version = null): ?array
    {
        $parser = new BancoPostaStatementParser();
        return (new StatementSupplementalTextSourceV1())->inspect($bytes, $hash ?? hash('sha256', $bytes),
            $mime, $parser->id(), $version ?? $parser->version(), $page, $row);
    }

    public function test_literal_header_is_separate_from_booked_movement_and_has_no_authority(): void
    {
        $bytes = $this->fixture();
        $result = $this->inspect($bytes);
        self::assertNotNull($result);
        $parser = new BancoPostaStatementParser();
        self::assertSame(hash('sha256', json_encode([1, 'd29c_literal_page_marker',
            hash('sha256', $bytes), $parser->id(), $parser->version(), 1, 3,
            hash('sha256', 'Pagina 1')], JSON_THROW_ON_ERROR)), $result['source_item_digest']);
        self::assertSame($result, $this->inspect($bytes));
        self::assertNull($result['booked_row_id']);
        self::assertNull($result['reviewer_id']);
        foreach (['classification_authority', 'activation_authority', 'posting_authority'] as $flag) {
            self::assertFalse($result[$flag]);
        }
        self::assertArrayNotHasKey('raw_text', $result);
        self::assertNull($this->inspect($bytes, row: 10));
        self::assertNull($this->inspect($bytes, row: 6));
    }

    public function test_unsupported_ambiguous_and_unbalanced_inputs_are_refused(): void
    {
        $bytes = $this->fixture();
        foreach ([
            str_replace('Pagina 1', 'Pagina 2', $bytes),
            str_replace('Pagina 1', 'Pagina 1|6,00', $bytes),
            str_replace('Pagina 1', 'Synthetic note', $bytes),
            $bytes."\nPage 1",
            str_replace('Saldo finale: 21,00', 'Saldo finale: 20,00', $bytes),
            str_replace('6,00|', '0,00|', $bytes),
            $bytes."\x00",
            str_replace("\n", "\f", $bytes),
        ] as $invalid) {
            self::assertNull($this->inspect($invalid));
        }
        self::assertNull($this->inspect($bytes, page: 2));
        self::assertNull($this->inspect($bytes, mime: 'application/pdf'));
        self::assertNull($this->inspect($bytes, version: 'unsupported'));
    }

    public function test_original_hash_and_exact_parser_version_are_required(): void
    {
        $bytes = $this->fixture();
        $altered = str_replace('Synthetic debit', 'Different synthetic debit', $bytes);
        self::assertNull($this->inspect($altered, hash: hash('sha256', $bytes)));
        self::assertNull($this->inspect($bytes, hash: strtoupper(hash('sha256', $bytes))));
        $first = $this->inspect($bytes);
        $second = $this->inspect($altered);
        self::assertNotNull($first);
        self::assertNotNull($second);
        self::assertNotSame($first['source_item_digest'], $second['source_item_digest']);
    }
}
