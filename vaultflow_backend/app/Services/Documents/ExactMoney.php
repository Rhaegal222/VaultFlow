<?php

declare(strict_types=1);

namespace App\Services\Documents;

use InvalidArgumentException;

final class ExactMoney
{
    // Bounded per-value magnitude; keep aggregate arithmetic inside 64-bit range.
    public const MAX_MINOR = 999999999999;

    public static function parse(string $value, string $decimalSeparator, int $scale = 2): int
    {
        if (! in_array($decimalSeparator, [',', '.'], true) || $scale < 0 || $scale > 3) {
            throw new InvalidArgumentException('Unsupported money format.');
        }
        $value = trim($value);
        $decimal = preg_quote($decimalSeparator, '~');
        $group = $decimalSeparator === ',' ? '\\.' : ',';
        $fraction = $scale === 0 ? '' : '(?:'.$decimal.'([0-9]{'.$scale.'}))?';
        if (! preg_match('~^([+-]?)([0-9]+|[0-9]{1,3}(?:'.$group.'[0-9]{3})+)'.$fraction.'$~D', $value, $m)) {
            throw new InvalidArgumentException('Invalid money value.');
        }
        $digits = str_replace($decimalSeparator === ',' ? '.' : ',', '', $m[2]);
        $digits = ltrim($digits.str_pad($m[3] ?? '', $scale, '0'), '0');
        if (strlen($digits) > 12) {
            throw new InvalidArgumentException('Money limit exceeded.');
        }
        $minor = (int) $digits;

        return $m[1] === '-' ? -$minor : $minor;
    }
}
