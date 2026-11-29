<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Numeric JSON lexeme, deliberately never represented as a PHP float. */
final readonly class ExactJsonNumber
{
    public function __construct(public string $lexeme)
    {
        if (strlen($lexeme) > 128 || ! preg_match('/^-?(?:0|[1-9][0-9]*)(?:[.][0-9]+)?(?:[eE][+-]?[0-9]+)?$/D', $lexeme)) {
            throw new InvalidArgumentException('Unsupported JSON number.');
        }
    }

    /** Exact positive decimal, with no rounding or truncation at the supported boundary. */
    public function positiveDecimal(): ?string
    {
        if (! preg_match('/^([0-9]+)(?:[.]([0-9]+))?(?:[eE]([+-]?[0-9]+))?$/D', $this->lexeme, $parts)) {
            return null;
        }
        $whole = $parts[1];
        $fraction = $parts[2] ?? '';
        $exponent = $parts[3] ?? '0';
        if (strlen(ltrim($exponent, '+-0')) > 3 || abs((int) $exponent) > 128) {
            return null;
        }
        $digits = $whole.$fraction;
        $point = strlen($whole) + (int) $exponent;
        if ($point <= 0) {
            $integer = '0';
            $fraction = str_repeat('0', -$point).$digits;
        } elseif ($point >= strlen($digits)) {
            $integer = $digits.str_repeat('0', $point - strlen($digits));
            $fraction = '';
        } else {
            $integer = substr($digits, 0, $point);
            $fraction = substr($digits, $point);
        }
        $integer = ltrim($integer, '0') ?: '0';
        $fraction = rtrim($fraction, '0');
        if (strlen($integer) > 30 || strlen($fraction) > 18 || ($integer === '0' && $fraction === '')) {
            return null;
        }

        return $integer.($fraction === '' ? '' : '.'.$fraction);
    }

    /** Timestamp field must be an actual unsigned integer JSON number. */
    public function unixSeconds(): ?int
    {
        if (! preg_match('/^(?:0|[1-9][0-9]{0,9})$/D', $this->lexeme)) {
            return null;
        }

        return (int) $this->lexeme;
    }
}
