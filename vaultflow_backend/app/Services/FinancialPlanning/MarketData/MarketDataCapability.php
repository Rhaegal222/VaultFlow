<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Declared support, not evidence that a feed is licensed, verified or actually real-time. */
final readonly class MarketDataCapability
{
    private function __construct(
        public string $kind,
        public string $delivery,
        public ?string $assetClass,
        public ?string $market,
        public string $currency,
        public ?string $quoteType,
        public ?string $baseCurrency,
    ) {
        if (! in_array($delivery, ['realtime', 'delayed', 'historical'], true)
            || ! preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidArgumentException('Invalid market data capability.');
        }
        if ($kind === 'quote' && (! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $assetClass ?? '')
            || ! preg_match('/^[A-Z0-9][A-Z0-9._:-]{0,63}$/D', $market ?? '')
            || ! in_array($quoteType, ['spot', 'bid', 'ask', 'clean', 'dirty'], true))) {
            throw new InvalidArgumentException('Invalid quote capability scope.');
        }
        if ($kind === 'fx' && (! preg_match('/^[A-Z]{3}$/D', $baseCurrency ?? '') || $baseCurrency === $currency)) {
            throw new InvalidArgumentException('Invalid directional FX capability.');
        }
    }

    public static function quote(string $assetClass, string $market, string $currency, string $quoteType, string $delivery): self
    {
        return new self('quote', $delivery, $assetClass, $market, $currency, $quoteType, null);
    }

    public static function fx(string $baseCurrency, string $quoteCurrency, string $delivery): self
    {
        return new self('fx', $delivery, null, null, $quoteCurrency, null, $baseCurrency);
    }

    public function key(): string
    {
        return implode('|', [$this->kind, $this->delivery, $this->assetClass, $this->market,
            $this->currency, $this->quoteType, $this->baseCurrency]);
    }
}
