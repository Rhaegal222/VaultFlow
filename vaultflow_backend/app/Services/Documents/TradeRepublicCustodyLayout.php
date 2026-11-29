<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\PdfExtraction;
use InvalidArgumentException;

/** Separate, explicitly labelled EUR custody snapshot. Never a cash ledger. */
final class TradeRepublicCustodyLayout
{
    /** @return array{cash:PdfExtraction,custody:?array} */
    public function split(PdfExtraction $document): array
    {
        $cash = $document->positionedPages;
        $positions = [];
        $seen = [];
        $mode = false;
        $date = null;
        $total = null;
        $header = null;
        $sum = 0;
        foreach ($document->positionedPages as $page => $geometry) {
            $kept = [];
            foreach ((new PdfLayoutRows())->rows($geometry) as $index => $row) {
                $words = $row['words'];
                $text = implode(' ', array_column($words, 'text'));
                if (preg_match('/^(Custody|Portfolio valuation)$/iD', $text)) {
                    $mode = true;
                    $header = null;
                    continue;
                }
                if (! $mode) {
                    array_push($kept, ...$words);
                    continue;
                }
                if (preg_match('/^Valuation date: ([0-9]{4}-[0-9]{2}-[0-9]{2})$/D', $text, $m)) {
                    $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $m[1]);
                    if ($parsed === false || $parsed->format('Y-m-d') !== $m[1] || ($date !== null && $date !== $m[1])) {
                        throw new InvalidArgumentException('Invalid custody date.');
                    }
                    $date = $m[1];
                    continue;
                }
                if (preg_match('/^Total custody value EUR: (.+)$/D', $text, $m)) {
                    if ($total !== null) { throw new InvalidArgumentException('Duplicate custody total.'); }
                    $total = ExactMoney::parse($m[1], '.');
                    continue;
                }
                if (mb_strtolower($text) === 'isin quantity value eur') {
                    $header = [(float) $words[0]['x_min'], (float) $words[1]['x_min'], (float) $words[2]['x_min']];
                    if ($header[1]-$header[0]<25 || $header[2]-$header[1]<25) {
                        throw new InvalidArgumentException('Ambiguous custody columns.');
                    }
                    continue;
                }
                if ($header === null || $total !== null || count($positions) >= 1000) {
                    throw new InvalidArgumentException('Unsupported custody section.');
                }
                $cells = [[], [], []];
                foreach ($words as $word) {
                    $column = $word['x_min'] >= $header[2]-6 ? 2 : ($word['x_min'] >= $header[1]-6 ? 1 : 0);
                    $cells[$column][] = $word['text'];
                }
                [$isin,$quantity,$raw] = array_map(static fn ($cell) => implode(' ', $cell), $cells);
                if (! preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $isin)
                    || isset($seen[$isin]) || ! preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,12})?$/D', $quantity)
                    || ! preg_match('/[1-9]/', $quantity)) {
                    throw new InvalidArgumentException('Invalid custody position.');
                }
                $value = ExactMoney::parse($raw, '.');
                if ($value < 0 || ($sum += $value) > ExactMoney::MAX_MINOR) {
                    throw new InvalidArgumentException('Invalid custody valuation.');
                }
                $seen[$isin] = true;
                $positions[] = ['isin'=>$isin,'quantity'=>$quantity,'value_minor'=>$value,
                    'page'=>$page,'row'=>$index+1,'y'=>$row['y']];
            }
            $cash[$page]['words'] = $kept;
        }
        if (! $mode) { return ['cash'=>$document,'custody'=>null]; }
        if ($date === null || $total === null || $positions === [] || $total !== $sum) {
            throw new InvalidArgumentException('Incomplete or unbalanced custody evidence.');
        }
        // Keep original page numbering, including pages containing only custody rows.
        return ['cash'=>new PdfExtraction($document->pages, $cash),
            'custody'=>['valuation_date'=>$date,'currency'=>'EUR','positions'=>$positions,'total_value_minor'=>$total]];
    }
}
