<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\PdfExtraction;
use InvalidArgumentException;

/** Strict positioned cash-activity layout; custody valuations are not cash movements. */
final class TradeRepublicPositionedLayout
{
    public function normalize(PdfExtraction $document): PdfExtraction
    {
        if (count($document->positionedPages) !== count($document->pages)) {
            throw new InvalidArgumentException('Missing broker page geometry.');
        }
        $pages = [];
        $sources = [];
        $lastPage = $lastRow = null;
        $recognized = false;
        foreach ($document->positionedPages as $number => $page) {
            $lines = [];
            $anchors = null;
            foreach ((new PdfLayoutRows())->rows($page) as $physicalIndex => $row) {
                $source = ['page' => $number, 'row' => $physicalIndex + 1, 'y' => $row['y']];
                $words = $row['words'];
                $text = implode(' ', array_column($words, 'text'));
                if (preg_match('/^(Trade Republic|Statement|Estratto conto|Page \d+|Pagina \d+)$/iu', $text)
                    || preg_match('/^(Period|Currency|Opening balance|Closing balance|Total credits|Total debits)\s*:/iu', $text)) {
                    $lines[] = $text;
                    $lastPage = $lastRow = null;
                    continue;
                }
                if (preg_match('/^(Cash activity|Movimenti di liquidità)$/iu', $text)) {
                    $lastPage = $lastRow = null;
                    continue;
                }
                // Refuse rather than merge portfolio valuations or unknown sections into cash.
                if (preg_match('/^(Custody|Portfolio valuation|Deposito titoli|Valore portafoglio)\b/iu', $text)) {
                    throw new InvalidArgumentException('Separate custody evidence requires a dedicated adapter.');
                }
                if (mb_strtolower($text) === 'date type description debit credit balance isin quantity') {
                    $anchors = array_map(static fn ($word) => (float) $word['x_min'], $words);
                    if (count($anchors) !== 8) {
                        throw new InvalidArgumentException('Invalid broker header.');
                    }
                    for ($i = 1; $i < 8; $i++) {
                        if ($anchors[$i] - $anchors[$i - 1] < 25) {
                            throw new InvalidArgumentException('Ambiguous broker columns.');
                        }
                    }
                    $recognized = true;
                    continue;
                }
                if ($anchors === null) {
                    throw new InvalidArgumentException('Unknown broker layout.');
                }
                $cells = array_fill(0, 8, []);
                foreach ($words as $word) {
                    $column = 0;
                    for ($i = 1; $i < 8; $i++) {
                        if ($word['x_min'] >= $anchors[$i] - 6) {
                            $column = $i;
                        }
                    }
                    $cells[$column][] = $word['text'];
                }
                $cells = array_map(static fn (array $cell): string => implode(' ', $cell), $cells);
                if ($cells[2] !== '' && ! str_contains($cells[2], '|') &&
                    $cells[0] === '' && $cells[1] === '' && implode('', array_slice($cells, 3)) === '') {
                    if ($lastPage === null || $lastRow === null) {
                        throw new InvalidArgumentException('Orphan broker description.');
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
                [$date, $kind, $description, $debit, $credit, $balance, $isin, $quantity] = $cells;
                if ($date === '' || $kind === '' || $description === '' || $balance === ''
                    || ($debit === '') === ($credit === '') || str_contains(implode('', $cells), '|')) {
                    throw new InvalidArgumentException('Incomplete broker movement.');
                }
                $kind = match (mb_strtolower($kind)) {
                    'transfer' => 'transfer', 'card payment' => 'card_payment', 'interest' => 'interest',
                    'dividend' => 'dividend', 'buy' => 'buy', 'sell' => 'sell', 'savings plan' => 'savings_plan',
                    'tax' => 'tax', 'refund' => 'refund', 'mmf buy' => 'money_market_buy',
                    'mmf sell' => 'money_market_sell',
                    default => throw new InvalidArgumentException('Unknown broker movement type.'),
                };
                $raw = $debit !== '' ? $debit : $credit;
                if (ExactMoney::parse($raw, '.') <= 0) {
                    throw new InvalidArgumentException('Invalid debit/credit magnitude.');
                }
                $lastPage = $number;
                $lastRow = count($lines);
                $sources[$number][$lastRow + 1] = [$source];
                $lines[] = implode('|', [$date, $kind, $description, ($debit !== '' ? '-' : '').$raw, $balance, $isin, $quantity]);
            }
            $pages[$number] = $lines === [] ? ['Page '.$number] : $lines;
        }
        if (! $recognized) {
            throw new InvalidArgumentException('Missing broker column headers.');
        }
        return new PdfExtraction(array_values(array_map(static fn (array $lines): string => implode("\n", $lines), $pages)), [], $sources);
    }
}
