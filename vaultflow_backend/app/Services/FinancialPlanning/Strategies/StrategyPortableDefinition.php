<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Strategies;

use InvalidArgumentException;
use JsonException;

/** Internal portable v1 subset, with no owner binding, executable content or runtime state. */
final readonly class StrategyPortableDefinition
{
    private const MAX_BYTES = 65536;
    private const MAX_STEPS = 128;

    private function __construct(public array $steps) {}

    public static function parse(string $json): self
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Portable strategy exceeds byte bound.');
        }
        try {
            $root = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
            $encoded = json_encode($root, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            throw new InvalidArgumentException('Invalid portable strategy JSON.');
        }
        // Deliberately canonical-only v1: reject duplicate object keys (which json_decode
        // otherwise collapses), alternate encodings and ambiguous representations.
        if (! is_array($root) || $encoded !== $json
            || ! self::keys($root, ['schema_version', 'steps']) || $root['schema_version'] !== 1
            || ! is_array($root['steps']) || ! array_is_list($root['steps'])
            || count($root['steps']) > self::MAX_STEPS) {
            throw new InvalidArgumentException('Invalid portable strategy envelope.');
        }
        $seen = [];
        foreach ($root['steps'] as $step) {
            if (! is_array($step) || ! self::keys($step, [
                'step_key', 'type', 'amount_source', 'custom_amount_minor', 'currency', 'from_alias', 'to_alias', 'fund_alias',
            ]) || ! self::identifier($step['step_key'])
                || ! in_array($step['type'], ['INCOME', 'EXPENSE', 'TRANSFER', 'CHECK'], true)
                || ! in_array($step['amount_source'], ['TOTAL_INCOME', 'SINKING_FUNDS', 'LIFESTYLE', 'SURPLUS', 'CUSTOM'], true)
                || ! self::optionalAlias($step['from_alias']) || ! self::optionalAlias($step['to_alias'])
                || ! self::optionalAlias($step['fund_alias'])) {
                throw new InvalidArgumentException('Invalid portable strategy step.');
            }
            $key = 'step:'.$step['step_key'];
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate portable strategy step.');
            }
            $seen[$key] = true;
            if ($step['amount_source'] === 'CUSTOM') {
                if (! is_string($step['custom_amount_minor'])
                    || ! preg_match('/^(0|[1-9][0-9]{0,17})$/D', $step['custom_amount_minor'])
                    || ! is_string($step['currency']) || ! preg_match('/^[A-Z]{3}$/D', $step['currency'])) {
                    throw new InvalidArgumentException('Invalid portable custom amount.');
                }
            } elseif ($step['custom_amount_minor'] !== null || $step['currency'] !== null) {
                throw new InvalidArgumentException('Unexpected portable custom amount.');
            }
            if ($step['type'] === 'TRANSFER' && ($step['from_alias'] === null || $step['to_alias'] === null
                || $step['from_alias'] === $step['to_alias'])) {
                throw new InvalidArgumentException('Invalid portable transfer aliases.');
            }
        }

        return new self($root['steps']);
    }

    /** Exact canonical serialization of already validated portable definitions. */
    public function export(): string
    {
        return json_encode(['schema_version' => 1, 'steps' => $this->steps], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    private static function keys(array $value, array $keys): bool
    {
        // Canonical field order is part of this bounded internal format.
        return array_keys($value) === $keys;
    }

    private static function identifier(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,47}$/D', $value) === 1;
    }

    private static function optionalAlias(mixed $value): bool
    {
        return $value === null || self::identifier($value);
    }
}
