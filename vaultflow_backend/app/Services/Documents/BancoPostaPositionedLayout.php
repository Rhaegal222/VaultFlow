<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\PdfExtraction;
use InvalidArgumentException;

/** Strict first positioned layout. No inferred amounts or silently discarded movement rows. */
final class BancoPostaPositionedLayout
{
    public function normalize(PdfExtraction $document): PdfExtraction
    {
        if (count($document->positionedPages) !== count($document->pages)) {
            throw new InvalidArgumentException('Missing native page geometry.');
        }
        $pages = [];
        $sources = [];
        $lastPage = null;
        $lastRow = null;
        $headerSeen = false;
        foreach ($document->positionedPages as $number => $page) {
            $lines = [];
            $anchors = null;
            foreach ((new PdfLayoutRows())->rows($page) as $physicalIndex => $row) {
                $source = ['page' => $number, 'row' => $physicalIndex + 1, 'y' => $row['y']];
                $words = $row['words'];
                $text = implode(' ', array_column($words, 'text'));
                if (preg_match('/^(BancoPosta|Estratto conto|Pagina \d+)$/iu', $text)
                    || preg_match('/^(Periodo|Valuta|Saldo iniziale|Saldo finale|Totale entrate|Totale uscite)\s*:/iu', $text)) {
                    $lines[] = $text;
                    $lastPage = $lastRow = null;
                    continue;
                }
                $head = $this->header($words);
                if ($head !== null) {
                    $anchors = $head;
                    $headerSeen = true;
                    continue;
                }
                if ($anchors === null) {
                    throw new InvalidArgumentException('Unrecognized BancoPosta layout before column header.');
                }
                $cells = array_fill(0, 5, []);
                // Assign by left edge to header-start intervals. Monetary columns
                // use their header left edge with a modest tolerance for right alignment.
                foreach ($words as $word) {
                    $x = $word['x_min'];
                    $column = 0;
                    for ($i = 1; $i < 5; $i++) {
                        if ($x >= $anchors[$i] - 12) {
                            $column = $i;
                        }
                    }
                    $cells[$column][] = $word['text'];
                }
                $cells = array_map(static fn (array $cell): string => implode(' ', $cell), $cells);
                if ($cells[0] === '' && $cells[1] === '' && $cells[2] !== '' && $cells[3] === '' && $cells[4] === '') {
                    if ($lastPage === null || $lastRow === null) {
                        throw new InvalidArgumentException('Orphan wrapped description.');
                    }
                    $sources[$lastPage][$lastRow + 1][] = $source;
                    if ($lastPage === $number) {
                        $parts = explode('|', $lines[$lastRow]);
                        $parts[2] .= ' '.$cells[2];
                        $lines[$lastRow] = implode('|', $parts);
                    } else {
                        $parts = explode('|', $pages[$lastPage][$lastRow]);
                        $parts[2] .= ' '.$cells[2];
                        $pages[$lastPage][$lastRow] = implode('|', $parts);
                    }
                    continue;
                }
                if (! preg_match('/^\d{2}\/\d{2}\/\d{4}$/D', $cells[0])
                    || ! preg_match('/^\d{2}\/\d{2}\/\d{4}$/D', $cells[1])
                    || $cells[2] === '' || str_contains($cells[2], '|')
                    || ($cells[3] === '') === ($cells[4] === '')) {
                    throw new InvalidArgumentException('Incomplete or ambiguous BancoPosta movement.');
                }
                $lastPage = $number;
                $lastRow = count($lines);
                $sources[$number][$lastRow + 1] = [$source];
                $lines[] = implode('|', $cells);
            }
            $pages[$number] = $lines;
        }
        if (! $headerSeen) {
            throw new InvalidArgumentException('Missing BancoPosta column headers.');
        }
        return new PdfExtraction(array_values(array_map(static fn (array $lines): string => implode("\n", $lines), $pages)), [], $sources);
    }

    private function header(array $words): ?array
    {
        $text = mb_strtolower(implode(' ', array_column($words, 'text')));
        if (! preg_match('/^data contabile data valuta descrizione uscite entrate$/u', $text)) {
            return null;
        }
        $anchors = array_map(static fn (int $i): float => (float) $words[$i]['x_min'], [0, 2, 4, 5, 6]);
        for ($i = 1; $i < 5; $i++) {
            if ($anchors[$i] - $anchors[$i - 1] < 30) {
                throw new InvalidArgumentException('Ambiguous column positions.');
            }
        }
        return $anchors;
    }
}
