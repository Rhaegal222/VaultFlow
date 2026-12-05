<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Explicit scenario calendar; never inferred from locale, client offset or country alone. */
final readonly class FiscalCalendar
{
    public function __construct(public string $timezone, public string $revision)
    {
        if (! in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL), true)
            || ! preg_match('/^[a-zA-Z0-9._-]{1,64}$/D', $revision)) {
            throw new InvalidArgumentException('Invalid fiscal calendar.');
        }
    }

    public function civilDate(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone($this->timezone))->format('Y-m-d');
    }

    public static function validateDate(string $date): void
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidArgumentException('Invalid fiscal civil date.');
        }
    }

    public function fingerprint(): string
    {
        return FiscalFingerprint::digest('calendar', [$this->timezone, $this->revision]);
    }
}
