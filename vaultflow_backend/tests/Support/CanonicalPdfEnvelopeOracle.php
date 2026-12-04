<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/** Test-only byte envelope for the locked CPDF 1.7 serializer, not a PDF parser. */
final class CanonicalPdfEnvelopeOracle
{
    public static function verify(string $pdf, array $parsedIds, string $pageStream, string $infoId): void
    {
        if (strlen($pdf) > 1048576 || ! str_starts_with($pdf, "%PDF-1.7\n")
            || preg_match('/\nstartxref\n([1-9][0-9]{0,6})\n%%EOF\n\z/D', $pdf, $end) !== 1) {
            self::invalid('envelope');
        }
        $xref = (int) $end[1];
        if ($xref < 10 || $xref >= strlen($pdf)
            || preg_match('/\Gxref\n0 ([1-9][0-9]{0,2})\n0000000000 65535 f \n/', $pdf, $head, 0, $xref) !== 1) {
            self::invalid('xref');
        }
        $size = (int) $head[1];
        if ($size < 2 || $size > 129 || count($parsedIds) !== $size - 1) {
            self::invalid('size');
        }
        $cursor = $xref + strlen($head[0]);
        $offsets = [];
        $expectedIds = [];
        for ($id = 1; $id < $size; $id++) {
            if (preg_match('/\G([0-9]{10}) 00000 n \n/', $pdf, $entry, 0, $cursor) !== 1) {
                self::invalid('entry');
            }
            $offset = (int) $entry[1];
            if ($offset <= ($offsets[$id - 1] ?? 8) || $offset >= $xref
                || ! str_starts_with(substr($pdf, $offset, 16), $id." 0 obj\n")) {
                self::invalid('offset');
            }
            $offsets[$id] = $offset;
            $expectedIds[] = $id.'_0';
            $cursor += strlen($entry[0]);
        }
        sort($parsedIds, SORT_STRING);
        sort($expectedIds, SORT_STRING);
        if ($parsedIds !== $expectedIds || $offsets[1] !== 9) {
            self::invalid('inventory');
        }
        if (preg_match('/\Gtrailer\n<<\n\/Size ([1-9][0-9]{0,2})\n\/Root 1 0 R\n\/Info ([1-9][0-9]{0,2}) 0 R\n\/ID\[<([0-9a-f]{32})><\3>\]\n>>\nstartxref\n([1-9][0-9]{0,6})\n%%EOF\n\z/D', $pdf, $trailer, 0, $cursor) !== 1
            || (int) $trailer[1] !== $size || (int) $trailer[2] <= 1
            || (int) $trailer[2] >= $size || (int) $trailer[4] !== $xref
            || $trailer[2].'_0' !== $infoId) {
            self::invalid('trailer');
        }
        $streams = 0;
        foreach ($offsets as $id => $offset) {
            $start = $offset + strlen($id." 0 obj\n");
            $limit = $offsets[$id + 1] ?? $xref;
            $region = substr($pdf, $start, $limit - $start);
            if (preg_match('/\nendobj\n+\z/D', $region, $close, PREG_OFFSET_CAPTURE) !== 1) {
                self::invalid('object-boundary');
            }
            $body = substr($region, 0, $close[0][1]);
            if (preg_match('/\A<< \/Filter \/FlateDecode\n\/Length ([1-9][0-9]{0,6}) >>\nstream\n/', $body, $streamHead) === 1) {
                $length = (int) $streamHead[1];
                $payload = substr($body, strlen($streamHead[0]), $length);
                if (++$streams !== 1 || strlen($payload) !== $length
                    || substr($body, strlen($streamHead[0]) + $length) !== "\nendstream") {
                    self::invalid('stream-boundary');
                }
                $decoded = @gzuncompress($payload, 65536);
                if (! is_string($decoded) || $decoded !== $pageStream) {
                    self::invalid('decoded-stream');
                }
                // The bounded first decode establishes the expansion size for these bytes.
                // Confirm that the zlib member consumes every declared compressed byte.
                $context = inflate_init(ZLIB_ENCODING_DEFLATE);
                if ($context === false || @inflate_add($context, $payload, ZLIB_FINISH) !== $decoded
                    || inflate_get_status($context) !== ZLIB_STREAM_END
                    || inflate_get_read_len($context) !== $length) {
                    self::invalid('compressed-closure');
                }
            } else {
                $body = trim($body, " \t\r\n");
                if (! ((str_starts_with($body, '<<') && str_ends_with($body, '>>'))
                    || (str_starts_with($body, '[') && str_ends_with($body, ']')))
                    || preg_match('/(?:^|\n)(?:[0-9]+ [0-9]+ obj|endobj|stream|endstream|xref|trailer|startxref)(?:\n|\z)/D', $body) !== 0) {
                    self::invalid('object-envelope');
                }
                CanonicalPdfDictionaryOracle::verify($body, $parsedIds, $id.'_0' === $infoId);
            }
        }
        if ($streams !== 1) {
            self::invalid('stream-count');
        }
    }

    private static function invalid(string $stage): never
    {
        throw new RuntimeException('Unexpected technical PDF byte envelope: '.$stage.'.');
    }
}
