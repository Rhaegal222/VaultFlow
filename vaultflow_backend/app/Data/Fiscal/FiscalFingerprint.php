<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use App\Data\Reconciliation\MinorAmount;
use DateTimeImmutable;
use DateTimeZone;

/** Versioned, domain-separated content identity. Not a signature or evidence verification. */
final class FiscalFingerprint
{
    public const FORMAT = 'fiscal-content-v1';

    /** Payload must be explicitly ordered by its owning contract. */
    public static function digest(string $domain, array $payload): string
    {
        return hash('sha256', json_encode([self::FORMAT, $domain, $payload], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public static function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }

    public static function money(?MinorAmount $value): ?array
    {
        return $value === null ? null : [(string) $value->minor, $value->currency, $value->scale];
    }
}
