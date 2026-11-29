<?php

declare(strict_types=1);

namespace App\Data\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class ManualLedgerCommand
{
    public function __construct(
        public string $operationKey,
        public LedgerOperation $kind,
        public string $assetId,
        public MinorAmount $amount,
        public string $bookedOn,
        public ?string $counterAssetId = null,
        public ?int $expectedCurrentMinor = null,
    ) {
        DateRange::date($bookedOn);
        if (! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || ! Str::isUuid($assetId) || strtolower($assetId) !== $assetId
            || ($counterAssetId !== null && (! Str::isUuid($counterAssetId) || strtolower($counterAssetId) !== $counterAssetId))
            || ($kind === LedgerOperation::Transfer) !== ($counterAssetId !== null)
            || $assetId === $counterAssetId
            || ($kind === LedgerOperation::Set) !== ($expectedCurrentMinor !== null)
            || $expectedCurrentMinor === PHP_INT_MIN
            || (in_array($kind, [LedgerOperation::Deposit, LedgerOperation::Withdrawal, LedgerOperation::Transfer], true) && $amount->minor <= 0)) {
            throw new InvalidArgumentException('Invalid manual ledger command.');
        }
    }

    public function digest(): string
    {
        return hash('sha256', json_encode([
            1, $this->kind->value, $this->assetId, $this->counterAssetId,
            (string) $this->amount->minor, $this->amount->currency, $this->amount->scale,
            $this->bookedOn, $this->expectedCurrentMinor === null ? null : (string) $this->expectedCurrentMinor,
        ], JSON_THROW_ON_ERROR));
    }
}
