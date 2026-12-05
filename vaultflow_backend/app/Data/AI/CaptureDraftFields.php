<?php

declare(strict_types=1);

namespace App\Data\AI;

use Illuminate\Support\Str;
use InvalidArgumentException;

/** Non-authoritative, nullable and exact capture input. No inferred fields. */
final readonly class CaptureDraftFields
{
    private function __construct(private array $fields) {}

    public static function fromFields(#[\SensitiveParameter] array $input): self
    {
        $fields = array_fill_keys(['kind', 'asset_id', 'amount_minor', 'currency', 'scale', 'booked_on'], null);
        if (array_diff_key($input, $fields) !== []) {
            self::invalid();
        }
        foreach ($fields as $key => $unused) {
            $fields[$key] = $input[$key] ?? null;
        }
        $kind = $fields['kind'];
        $asset = $fields['asset_id'];
        $amount = $fields['amount_minor'];
        $currency = $fields['currency'];
        $scale = $fields['scale'];
        $date = $fields['booked_on'];
        if (($kind !== null && (! is_string($kind) || ! in_array($kind, ['deposit', 'withdrawal'], true)))
            || ($asset !== null && (! is_string($asset) || ! Str::isUuid($asset) || strtolower($asset) !== $asset))
            || ($amount !== null && (! is_string($amount) || ! preg_match('/^(0|[1-9][0-9]{0,18})$/D', $amount)
                || (strlen($amount) === strlen((string) PHP_INT_MAX) && strcmp($amount, (string) PHP_INT_MAX) > 0)))
            || ($currency !== null && (! is_string($currency) || ! preg_match('/^[A-Z]{3}$/D', $currency)))
            || ($scale !== null && (! is_int($scale) || $scale < 0 || $scale > 18))
            || ($date !== null && (! is_string($date) || ! preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
                || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])))) {
            self::invalid();
        }
        return new self($fields);
    }

    public function fields(): array
    {
        return $this->fields;
    }

    /** Shape only: P3 still checks enrollment, civil period and posting policy. */
    public function completePositiveFields(): ?array
    {
        return in_array(null, $this->fields, true) || $this->fields['amount_minor'] === '0'
            ? null : $this->fields;
    }

    private static function invalid(): never
    {
        throw new InvalidArgumentException('Invalid capture draft field shape.');
    }
}
