<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\FxCaptureReplayCheck;
use App\Services\FinancialPlanning\MarketData\FxRateCandidate;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use App\Services\FinancialPlanning\MarketData\StoredFxRateCandidate;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class FxCaptureReplayCheckTest extends TestCase
{
    private const BODY = '[{"base":"EUR","quote":"USD","date":"2020-06-15","rate":1.234e0}]';

    private function manifest(string $version = 'v1', int $limit = 1024): ProviderTransportManifest
    {
        return new ProviderTransportManifest(new MarketDataProviderDefinition('frankfurter-ecb', $version,
            [MarketDataCapability::fx('EUR', 'USD', 'historical')], 1000, 10),
            ['daily_rates' => new ProviderHttpEndpoint('api.frankfurter.dev', '/v2/providers/ecb/rates')], $limit);
    }

    private function stored(ProviderTransportManifest $manifest, ?string $bytes = self::BODY,
        string $rate = '1.234'): StoredFxRateCandidate
    {
        $date = new DateTimeImmutable('2020-06-16T12:00:00Z');
        return new StoredFxRateCandidate('synthetic-replay', $manifest->fingerprint(), 'historical', $date,
            $date, $date, new FxRateCandidate('frankfurter-ecb', 'v1', 'EUR', 'USD', $rate, null,
                null, null, $date, $date, '2020-06-15', $bytes === null ? null : hash('sha256', $bytes)));
    }

    public function test_matching_bytes_never_grant_authority_and_missing_is_unknown(): void
    {
        $manifest = $this->manifest();
        $check = new FxCaptureReplayCheck();
        $stored = $this->stored($manifest);
        $result = $check->inspect($stored, $manifest, self::BODY);
        self::assertSame('consistent_bytes', $result['status']);
        self::assertNull($result['reason']);
        foreach (['provenance_verified', 'entitlement_verified', 'qualified', 'binding_authority',
            'posting_authority', 'statutory_authority', 'execution_authority'] as $flag) {
            self::assertFalse($result[$flag]);
        }
        self::assertSame('unavailable', $check->inspect($stored, $manifest, null)['status']);
        self::assertSame('unavailable', $check->inspect($this->stored($manifest, null), $manifest, self::BODY)['status']);
    }

    public function test_matching_digest_is_not_enough_for_scope_or_candidate_consistency(): void
    {
        $manifest = $this->manifest();
        $check = new FxCaptureReplayCheck();
        self::assertSame('response_bytes_mismatch', $check->inspect($this->stored($manifest),
            $manifest, self::BODY.' ')['reason']);
        self::assertSame('capture_scope_mismatch', $check->inspect($this->stored($manifest),
            $this->manifest('v2'), self::BODY)['reason']);
        self::assertSame('response_candidate_mismatch', $check->inspect($this->stored($manifest, self::BODY, '1.235'),
            $manifest, self::BODY)['reason']);
        foreach ([
            '[{"base":"USD","quote":"EUR","date":"2020-06-15","rate":1.234}]',
            '[{"base":"EUR","quote":"USD","date":"2020-06-16","rate":1.234}]',
            '[{"base":"EUR","quote":"USD","date":"2020-06-15","rate":"1.234"}]',
            '[]',
            '[{"base":"EUR","quote":"USD","date":"2020-06-15","rate":1.234,"rate":1.234}]',
            '{"0":{"base":"EUR","quote":"USD","date":"2020-06-15","rate":1.234}}',
        ] as $body) {
            $result = $check->inspect($this->stored($manifest, $body), $manifest, $body);
            self::assertSame('mismatch', $result['status']);
            self::assertFalse($result['qualified']);
        }
        $small = $this->manifest(limit: 16);
        self::assertSame('response_bytes_mismatch', $check->inspect($this->stored($small),
            $small, self::BODY)['reason']);
    }
}
