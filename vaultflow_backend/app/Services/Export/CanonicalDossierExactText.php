<?php

declare(strict_types=1);

namespace App\Services\Export;

/**
 * Lossless technical text candidate, not an approved localized display policy.
 * Accepts only the validated summary-only render input. No I/O or arithmetic.
 */
final class CanonicalDossierExactText
{
    /** Preserve metric kind/state/value and add a nullable exact text token. */
    public static function project(CanonicalDossierRenderInput $input): array
    {
        $data = $input->toArray();
        $currency = $data['scope']['currency'];
        $scale = $data['scope']['scale'];
        foreach ($data['metrics'] as &$metric) {
            $value = $metric['value'];
            $metric['exact_text'] = $value === null ? null : match ($metric['kind']) {
                'minor' => self::decimal($value, $scale).' '.$currency,
                'minor_ratio' => '('.self::decimal($value['numerator'], $scale).' / '.$value['denominator'].') '.$currency,
                'percent_ratio' => '('.$value['numerator'].' / '.$value['denominator'].') %',
            };
        }
        unset($metric);

        $data['contract'] = 'p5_canonical_dossier_exact_text';

        return $data;
    }

    /** Insert a radix point without integer/float conversion or rounding. */
    private static function decimal(string $minor, int $scale): string
    {
        $negative = str_starts_with($minor, '-');
        $digits = $negative ? substr($minor, 1) : $minor;
        if ($scale === 0) {
            return $minor;
        }
        $digits = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);

        return ($negative ? '-' : '').substr($digits, 0, -$scale).'.'.substr($digits, -$scale);
    }
}
