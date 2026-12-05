<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/** Test-only grammar for the unrotated, black, Courier CPDF technical preview. */
final class CanonicalPdfContentOracle
{
    public static function verify(string $stream, array $lines): array
    {
        if (strlen($stream) > 65536 || count($lines) < 1 || count($lines) > 56
            || preg_match('/\A[\x09\x0A\x0D\x20-\x7E]+\z/D', $stream) !== 1) {
            self::invalid('bounds');
        }
        $expected = '';
        foreach ($lines as $line) {
            if (! is_string($line) || preg_match('/\A[ -~]{1,90}\z/D', $line) !== 1) {
                self::invalid('expected');
            }
            $expected .= str_replace(' ', '', $line);
        }
        // CPDF addText emits one literal in TJ, escaping parentheses and backslash.
        // No hex strings, octal escapes, extra TJ operands, comments or arbitrary operators.
        $text = <<<'REGEX'
~\GBT\s+([0-9]{1,3}(?:\.[0-9]{1,3})?)\s+([0-9]{1,3}(?:\.[0-9]{1,3})?)\s+Td(?:\s+/(F[1-9][0-9]?)\s+8(?:\.0)?\s+Tf\s+\[\s*\(((?:[\x20-\x27\x2A-\x5B\x5D-\x7E]|\\[()\\]){1,180})\)\s*\]\s+TJ)?\s+ET(?=\s|\z)~D
REGEX;
        $offset = 0;
        $graphicsDepth = 0;
        $blocks = 0;
        $actual = '';
        $fonts = [];
        $states = [];
        while ($offset < strlen($stream)) {
            if (preg_match('/\G\s+/', $stream, $match, 0, $offset) === 1) {
                $offset += strlen($match[0]);
                continue;
            }
            if (preg_match($text, $stream, $match, 0, $offset) === 1) {
                if (++$blocks > 128 || (float) $match[1] > 596 || (float) $match[2] > 842) {
                    self::invalid('text-bounds');
                }
                if (($match[3] ?? '') !== '') {
                    $fonts[$match[3]] = true;
                }
                $literal = strtr($match[4] ?? '', ['\\(' => '(', '\\)' => ')', '\\\\' => '\\']);
                if (strlen($literal) > 90) {
                    self::invalid('text-bounds');
                }
                $actual .= str_replace(' ', '', $literal);
            } elseif (preg_match('/\G(?:0(?:\.0{1,3})?\s+){3}(?:rg|RG)(?=\s|\z)/', $stream, $match, 0, $offset) === 1) {
                // Black color only.
            } elseif (preg_match('/\G\/(GS[1-9][0-9]?)\s+gs(?=\s|\z)/', $stream, $match, 0, $offset) === 1) {
                $states[$match[1]] = true;
            } elseif (preg_match('/\G[qQ](?=\s|\z)/', $stream, $match, 0, $offset) === 1) {
                $graphicsDepth += $match[0] === 'q' ? 1 : -1;
                if ($graphicsDepth < 0 || $graphicsDepth > 16) {
                    self::invalid('graphics-stack');
                }
            } else {
                self::invalid('operator');
            }
            $offset += strlen($match[0]);
        }
        if ($graphicsDepth !== 0 || $blocks < 1 || $actual !== $expected) {
            self::invalid('payload');
        }

        return ['fonts' => array_keys($fonts), 'states' => array_keys($states)];
    }

    private static function invalid(string $stage): never
    {
        throw new RuntimeException('Unexpected technical PDF content grammar: '.$stage.'.');
    }
}
