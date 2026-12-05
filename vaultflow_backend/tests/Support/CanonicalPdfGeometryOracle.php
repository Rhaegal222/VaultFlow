<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/** Test-only oracle for the fixed, single-page Courier technical dossier. */
final class CanonicalPdfGeometryOracle
{
    // Observed on exact C86 Dompdf/Poppler CI: 10.375–10.376pt, doubled after the header.
    private const ROW_PITCH = 10.375;

    private const ROW_PITCH_TOLERANCE = 0.1;

    public static function lines(array $page, bool $syntheticPitchDiagnostics = false): array
    {
        $width = $page['width'];
        $height = $page['height'];
        $words = $page['words'];
        if (! is_finite($width) || ! is_finite($height)
            || abs($width - 595.28) > 1 || abs($height - 841.89) > 1
            || count($words) < 1 || count($words) > 1024) {
            self::invalid();
        }
        foreach ($words as $word) {
            [$x1, $y1, $x2, $y2] = [$word['x_min'], $word['y_min'], $word['x_max'], $word['y_max']];
            foreach ([$x1, $y1, $x2, $y2] as $value) {
                if (! is_finite($value)) {
                    self::invalid();
                }
            }
            // Six-point allowance around the nominal 36-point margins.
            if ($x1 < 30 || $y1 < 30 || $x2 > $width - 30 || $y2 > $height - 30
                || $x2 <= $x1 || $y2 <= $y1 || $word['text'] === '') {
                self::invalid();
            }
            // Fixed Courier 8pt has a 4.8pt ASCII advance. Allow one point
            // for parser/font-metric variation across the whole word.
            if (preg_match('/\A[!-~]{1,90}\z/D', $word['text']) !== 1
                || abs(($x2 - $x1) - strlen($word['text']) * 4.8) > 1.0) {
                self::invalid();
            }
        }
        usort($words, static fn (array $a, array $b): int => $a['y_min'] <=> $b['y_min'] ?: $a['x_min'] <=> $b['x_min']);
        $rows = [];
        foreach ($words as $word) {
            $last = count($rows) - 1;
            if ($last < 0 || abs($word['y_min'] - $rows[$last][0]['y_min']) > 0.75) {
                $rows[] = [$word];
            } else {
                $rows[$last][] = $word;
            }
        }
        $lines = [];
        $previousBottom = null;
        $previousTop = null;
        $pitchFailures = [];
        foreach ($rows as $index => $row) {
            usort($row, static fn (array $a, array $b): int => $a['x_min'] <=> $b['x_min']);
            $top = min(array_column($row, 'y_min'));
            $bottom = max(array_column($row, 'y_max'));
            if ($previousBottom !== null && $top < $previousBottom + 1) {
                self::invalid();
            }
            // Exactly one blank row follows the nine header lines.
            $expectedPitch = ($index === 9 ? 2 : 1) * self::ROW_PITCH;
            if ($previousTop !== null && abs(($top - $previousTop) - $expectedPitch) > self::ROW_PITCH_TOLERANCE) {
                if (! $syntheticPitchDiagnostics) {
                    self::invalid();
                }
                // Synthetic tests only: bounded numeric evidence, never words or PDF bytes.
                if (count($pitchFailures) < 56) {
                    $pitchFailures[] = sprintf('%d:%.3F/%.3F', $index, $top - $previousTop, $expectedPitch);
                }
            }
            $previousBottom = $bottom;
            $previousTop = $top;
            $previousRight = null;
            foreach ($row as $word) {
                if ($previousRight !== null && $word['x_min'] < $previousRight - 0.25) {
                    self::invalid();
                }
                // Reconstructed spaces must correspond to a real one-cell gap.
                if ($previousRight !== null && abs(($word['x_min'] - $previousRight) - 4.8) > 1.0) {
                    self::invalid();
                }
                $previousRight = $word['x_max'];
            }
            $lines[] = implode(' ', array_column($row, 'text'));
        }

        if ($pitchFailures !== []) {
            throw new RuntimeException('Unexpected technical PDF geometry. Synthetic row pitch (row:observed/expected pt): '.implode(', ', $pitchFailures));
        }

        return $lines;
    }

    private static function invalid(): never
    {
        throw new RuntimeException('Unexpected technical PDF geometry.');
    }
}
