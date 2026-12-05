<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Declared, revision-bound terms. Null means unknown/not supplied, never a default or proof of applicability. */
final readonly class InstrumentMetadata
{
    public function __construct(
        public ?string $issuerId = null,
        public ?string $quoteConvention = null,
        public ?string $nominalValue = null,
        public ?string $nominalCurrency = null,
        public ?int $quantityScale = null,
        public ?string $tickSize = null,
        public ?string $lotSize = null,
        public ?string $contractMultiplier = null,
        public ?string $maturityOn = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?string $tradingTimezone = null,
        public ?string $calendarId = null,
        public ?string $calendarVersion = null,
        public ?string $sourceRevision = null,
        public ?string $evidenceDigest = null,
        public ?DateTimeImmutable $publishedAt = null,
    ) {
        foreach ([$issuerId, $calendarId, $calendarVersion, $sourceRevision] as $id) {
            if ($id !== null && ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:\/-]{0,127}$/D', $id)) {
                throw new InvalidArgumentException('Invalid instrument metadata identifier.');
            }
        }
        foreach ([$nominalValue, $tickSize, $lotSize, $contractMultiplier] as $value) {
            if ($value !== null && (! preg_match('/^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $value)
                || trim($value, '0.') === '')) {
                throw new InvalidArgumentException('Instrument terms require exact positive decimal strings.');
            }
        }
        if (($quoteConvention !== null && ! in_array($quoteConvention, ['currency_per_unit', 'percent_of_nominal', 'index_points'], true))
            || (($nominalValue === null) !== ($nominalCurrency === null))
            || ($nominalCurrency !== null && ! preg_match('/^[A-Z]{3}$/D', $nominalCurrency))
            || ($quoteConvention === 'percent_of_nominal' && $nominalValue === null)
            || ($quantityScale !== null && ($quantityScale < 0 || $quantityScale > 18))
            || ($lotSize !== null && $quantityScale !== null && self::fractionDigits($lotSize) > $quantityScale)
            || ($tradingTimezone !== null && (! preg_match('/^(UTC|[A-Za-z_]+(\/[A-Za-z0-9_+.-]+)+)$/D', $tradingTimezone) || ! in_array($tradingTimezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL), true)))
            || (($calendarId === null) !== ($calendarVersion === null))
            || ($calendarId !== null && $tradingTimezone === null)
            || (($sourceRevision === null) !== ($evidenceDigest === null))
            || ($evidenceDigest !== null && ! preg_match('/^[a-f0-9]{64}$/D', $evidenceDigest))) {
            throw new InvalidArgumentException('Invalid or incomplete instrument terms.');
        }
        if ($maturityOn !== null && (! preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $maturityOn, $date)
            || ! checkdate((int) $date[2], (int) $date[3], (int) $date[1]))) {
            throw new InvalidArgumentException('Invalid maturity date.');
        }
        // Expiry and maturity are different concepts. No implicit market-close timezone or calendar.
    }

    private static function fractionDigits(string $decimal): int
    {
        $parts = explode('.', $decimal, 2);

        return strlen(rtrim($parts[1] ?? '', '0'));
    }

    /** ISO 6166 syntax and Luhn checksum only; not issuance or ownership verification. */
    public static function validIsin(string $isin): bool
    {
        if (! preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $isin)) {
            return false;
        }
        $digits = '';
        foreach (str_split($isin) as $character) {
            $digits .= ctype_digit($character) ? $character : (string) (ord($character) - 55);
        }
        $sum = 0;
        $double = false;
        foreach (str_split(strrev($digits)) as $character) {
            $value = (int) $character * ($double ? 2 : 1);
            $sum += $value > 9 ? $value - 9 : $value;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }

    /** Stable storage representation. Exact decimal spelling is preserved, dates normalized to UTC. */
    public function storage(): array
    {
        return [
            'issuer_id' => $this->issuerId,
            'quote_convention' => $this->quoteConvention,
            'nominal_value' => $this->nominalValue,
            'nominal_currency' => $this->nominalCurrency,
            'quantity_scale' => $this->quantityScale,
            'tick_size' => $this->tickSize,
            'lot_size' => $this->lotSize,
            'contract_multiplier' => $this->contractMultiplier,
            'maturity_on' => $this->maturityOn,
            'expires_at' => self::timestamp($this->expiresAt),
            'trading_timezone' => $this->tradingTimezone,
            'calendar_id' => $this->calendarId,
            'calendar_version' => $this->calendarVersion,
            'source_revision' => $this->sourceRevision,
            'evidence_digest' => $this->evidenceDigest,
            'published_at' => self::timestamp($this->publishedAt),
        ];
    }

    public static function fromStorage(array $row): self
    {
        return new self(
            $row['issuer_id'], $row['quote_convention'], $row['nominal_value'], $row['nominal_currency'],
            $row['quantity_scale'] === null ? null : (int) $row['quantity_scale'],
            $row['tick_size'], $row['lot_size'], $row['contract_multiplier'], $row['maturity_on'],
            $row['expires_at'] === null ? null : new DateTimeImmutable($row['expires_at']),
            $row['trading_timezone'], $row['calendar_id'], $row['calendar_version'],
            $row['source_revision'], $row['evidence_digest'],
            $row['published_at'] === null ? null : new DateTimeImmutable($row['published_at']),
        );
    }

    private static function timestamp(?DateTimeImmutable $value): ?string
    {
        return $value?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }
}
