<?php

declare(strict_types=1);

namespace App\Data\Accounting;

use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Untrusted explicit manual declaration, normalized without floats.
 * No owner, credential, journal key, posting authority or route binding.
 */
final readonly class ManualIngressDeclaration
{
    private function __construct(
        public string $operationId,
        public LedgerOperation $kind,
        public string $assetId,
        public MinorAmount $amount,
        public string $bookedOn,
        public ?string $counterAssetId,
        public ?int $expectedCurrentMinor,
        public string $declarationDigest,
    ) {}

    public static function fromFields(array $fields): self
    {
        $keys = array_keys($fields);
        sort($keys, SORT_STRING);
        if ($keys !== ['amount_minor', 'asset_id', 'booked_on', 'confirmed', 'counter_asset_id', 'currency',
            'expected_current_minor', 'kind', 'operation_id', 'scale', 'version']
            || $fields['version'] !== 1 || $fields['confirmed'] !== true
            || ! is_string($fields['operation_id']) || ! Str::isUuid($fields['operation_id'])
            || strtolower($fields['operation_id']) !== $fields['operation_id']
            || ! is_string($fields['kind']) || ! is_string($fields['asset_id'])
            || ! is_string($fields['currency']) || ! is_int($fields['scale'])
            || ! is_string($fields['booked_on'])
            || ($fields['counter_asset_id'] !== null && ! is_string($fields['counter_asset_id']))) {
            throw new InvalidArgumentException('Invalid manual ingress declaration.');
        }
        $kind = LedgerOperation::tryFrom($fields['kind']);
        if ($kind === null) {
            throw new InvalidArgumentException('Unsupported manual ingress operation.');
        }

        $amount = new MinorAmount(self::minor($fields['amount_minor']), $fields['currency'], $fields['scale']);
        $expected = $fields['expected_current_minor'] === null ? null : self::minor($fields['expected_current_minor']);

        // Reuse existing domain validation only; this temporary command is
        // never returned or posted. The future ingress key is server-derived.
        $validated = new ManualLedgerCommand($fields['operation_id'], $kind, $fields['asset_id'], $amount,
            $fields['booked_on'], $fields['counter_asset_id'], $expected);
        $digest = hash('sha256', json_encode([1, 'manual_ingress_declaration',
            $fields['operation_id'], $validated->digest(), true], JSON_THROW_ON_ERROR));

        return new self($fields['operation_id'], $kind, $validated->assetId, $amount,
            $validated->bookedOn, $validated->counterAssetId, $expected, $digest);
    }

    private static function minor(mixed $value): int
    {
        // Canonical base-ten integer text only; reject -0, exponent, leading
        // zeros, decimals, JSON numbers and the excluded INT_MIN sentinel.
        if (! is_string($value) || strlen($value) > 20
            || ! preg_match('/^(?:0|-?[1-9][0-9]*)$/D', $value)) {
            throw new InvalidArgumentException('Exact minor-unit string required.');
        }
        $magnitude = ltrim($value, '-');
        $maximum = (string) PHP_INT_MAX;
        if (strlen($magnitude) > strlen($maximum)
            || (strlen($magnitude) === strlen($maximum) && strcmp($magnitude, $maximum) > 0)) {
            throw new InvalidArgumentException('Minor-unit integer out of range.');
        }

        return (int) $value;
    }
}
