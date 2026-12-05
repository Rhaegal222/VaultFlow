<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/** Decoded response with digest of original bytes; digest is not a signature or source attestation. */
final readonly class ProviderJsonCapture
{
    public function __construct(public array $data, public string $responseDigest) {}
}
