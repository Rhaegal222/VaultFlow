<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Strategies;

use InvalidArgumentException;

/** Declared diagnostic input, not a verified source, ownership or completion receipt. */
final readonly class DeclaredStrategyStepEvidence
{
    public function __construct(
        public int $ownerId,
        public string $strategyId,
        public int $version,
        public string $definitionDigest,
        public string $period,
        public string $stepKey,
        public string $amountSource,
        public ?string $amountMinor,
        public ?string $currency,
        public ?int $scale,
        public string $checklistState,
        public string $evidenceDigest,
    ) {
        if ($ownerId < 1 || ! self::identifier($strategyId) || $version < 1
            || ! self::digest($definitionDigest) || ! self::validPeriod($period)
            || ! self::identifier($stepKey) || ! self::digest($evidenceDigest)
            || ! in_array($amountSource, ['TOTAL_INCOME', 'SINKING_FUNDS', 'LIFESTYLE', 'SURPLUS', 'CUSTOM'], true)
            || ! in_array($checklistState, ['unknown', 'not_started', 'checked', 'reversed'], true)
            || ($amountMinor === null && ($currency !== null || $scale !== null))
            || ($amountMinor !== null && (! preg_match('/^(0|-?[1-9][0-9]{0,17})$/D', $amountMinor)
                || $currency === null || ! preg_match('/^[A-Z]{3}$/D', $currency)
                || $scale === null || $scale < 0 || $scale > 8))) {
            throw new InvalidArgumentException('Invalid declared strategy evidence.');
        }
    }

    public static function identifier(string $value): bool
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,47}$/D', $value) === 1;
    }

    public static function digest(string $value): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', $value) === 1;
    }

    public static function validPeriod(string $value): bool
    {
        return preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $value) === 1;
    }
}
