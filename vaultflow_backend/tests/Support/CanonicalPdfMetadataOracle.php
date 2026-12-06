<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/** Test-only oracle for decoded metadata and selected active-content channels. */
final class CanonicalPdfMetadataOracle
{
    public static function verify(string $custom, string $xmp, string $javascript, string $urls): void
    {
        if (strlen($custom) > 4096 || trim($xmp) !== '' || trim($javascript) !== ''
            || preg_match('/\APage[ \t]+Type[ \t]+URL[ \t]*\r?\n?\z/D', $urls) !== 1) {
            self::invalid();
        }
        $fields = [];
        foreach (explode("\n", rtrim($custom, "\r\n")) as $line) {
            if (preg_match('/\A([A-Za-z]+):[ \t]*([^\r\n]*)\r?\z/D', $line, $match) !== 1
                || array_key_exists($match[1], $fields)) {
                self::invalid();
            }
            $fields[$match[1]] = $match[2];
        }
        if (($fields['Title'] ?? null) !== 'Canonical dossier - technical preview') {
            self::invalid();
        }
        foreach ($fields as $key => $value) {
            $valid = match ($key) {
                'Title' => true,
                'Author', 'Subject', 'Keywords', 'Creator' => $value === '',
                'Producer' => preg_match('/\Adompdf [0-9]+\.[0-9]+\.[0-9]+ \+ CPDF\z/D', $value) === 1,
                'CreationDate', 'ModDate' => preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(?:Z|[+-][0-9]{2}:[0-9]{2})\z/D', $value) === 1,
                default => false,
            };
            if (! $valid) {
                self::invalid();
            }
        }
    }

    private static function invalid(): never
    {
        throw new RuntimeException('Unexpected technical PDF metadata or active content.');
    }
}
