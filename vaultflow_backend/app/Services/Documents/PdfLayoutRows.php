<?php
declare(strict_types=1);

namespace App\Services\Documents;

final class PdfLayoutRows
{
    /** Group native words by vertical center in PDF points; retain horizontal positions. */
    public function rows(array $page, float $tolerance = 2.0): array
    {
        if (! is_finite($tolerance) || $tolerance <= 0 || $tolerance > 10) {
            throw new \InvalidArgumentException('Invalid row tolerance.');
        }
        $words = $page['words'] ?? [];
        usort($words, static fn (array $a, array $b): int =>
            (($a['y_min'] + $a['y_max']) <=> ($b['y_min'] + $b['y_max'])) ?: ($a['x_min'] <=> $b['x_min']));
        $rows = [];
        foreach ($words as $word) {
            $center = ($word['y_min'] + $word['y_max']) / 2;
            $last = count($rows) - 1;
            if ($last < 0 || abs($center - $rows[$last]['y']) > $tolerance) {
                $rows[] = ['y' => $center, 'words' => [$word]];
            } else {
                $rows[$last]['words'][] = $word;
            }
        }
        foreach ($rows as &$row) {
            usort($row['words'], static fn (array $a, array $b): int => $a['x_min'] <=> $b['x_min']);
        }
        unset($row);
        return $rows;
    }
}
