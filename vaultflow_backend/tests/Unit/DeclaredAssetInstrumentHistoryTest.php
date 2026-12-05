<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\DeclaredAssetInstrumentHistory;
use App\Services\FinancialPlanning\MarketData\DeclaredAssetInstrumentRevision;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredAssetInstrumentHistoryTest extends TestCase
{
    private const ASSET = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const CUSTODY = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const EVIDENCE = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';

    private function revision(int $version = 1, string $effective = '2049-01-01',
        string $known = '2049-01-02T10:00:00Z', string $recorded = '2049-01-02T11:00:00Z',
        ?string $instrument = 'synthetic-001', string $state = 'declared', int $owner = 42,
        string $asset = self::ASSET, string $custody = self::CUSTODY, string $digest = ''): DeclaredAssetInstrumentRevision
    {
        return new DeclaredAssetInstrumentRevision($owner, $asset, $custody, $version, $effective,
            new DateTimeImmutable($known), new DateTimeImmutable($recorded), $state, $instrument,
            $instrument === null ? null : 1, self::EVIDENCE, $digest === '' ? str_repeat('a', 64) : $digest);
    }

    private function inspect(array $revisions, string $day = '2049-03-01',
        string $known = '2049-03-01T00:00:00Z', string $recorded = '2049-03-01T00:00:00Z'): array
    {
        return (new DeclaredAssetInstrumentHistory())->inspect(42, self::ASSET, self::CUSTODY,
            $revisions, $day, new DateTimeImmutable($known), new DateTimeImmutable($recorded));
    }

    public function test_late_correction_does_not_change_earlier_knowledge_or_recorded_projection(): void
    {
        $first = $this->revision();
        $corrected = $this->revision(2, known: '2049-02-01T10:00:00Z', recorded: '2049-02-03T11:00:00Z',
            instrument: 'synthetic-002');
        $history = [$first, $corrected];
        self::assertSame($first->fingerprint(), $this->inspect($history, known: '2049-01-31')['revision_fingerprint']);
        self::assertSame($first->fingerprint(), $this->inspect($history, recorded: '2049-02-03T10:59:59.999999Z')['revision_fingerprint']);
        $result = $this->inspect($history, recorded: '2049-02-03T11:00:00Z');
        self::assertSame('synthetic-002', $result['instrument_id']);
        self::assertSame($corrected->fingerprint(), $result['revision_fingerprint']);
        self::assertSame('held', $result['status']);
        self::assertFalse($result['historical_identity_bound']);
        self::assertFalse($result['history_completeness_proven']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['posting_authority']);
    }

    public function test_effective_day_and_withdrawal_are_explicit_without_old_alias_fallback(): void
    {
        $first = $this->revision();
        $withdrawn = $this->revision(2, '2049-02-01', '2049-02-01T10:00:00Z', '2049-02-01T11:00:00Z', null, 'withdrawn');
        $olderCorrection = $this->revision(3, '2049-01-01', '2049-02-02T10:00:00Z', '2049-02-02T11:00:00Z', 'synthetic-old-correction');
        $history = [$first, $withdrawn, $olderCorrection];
        self::assertSame('missing', $this->inspect([], day: '2049-01-01')['identity_status']);
        self::assertSame('missing', $this->inspect($history, day: '2048-12-31')['identity_status']);
        self::assertSame('synthetic-old-correction', $this->inspect($history, day: '2049-01-31')['instrument_id']);
        $result = $this->inspect($history, day: '2049-02-01');
        self::assertSame('withdrawn', $result['identity_status']);
        self::assertSame(2, $result['revision_version']);
        self::assertNull($result['instrument_id']);
        self::assertNull($result['instrument_version']);
    }

    public function test_foreign_scope_gaps_duplicates_and_chronology_are_rejected(): void
    {
        $first = $this->revision();
        foreach ([
            [$this->revision(owner: 43)],
            [$this->revision(asset: self::EVIDENCE)],
            [$this->revision(custody: self::EVIDENCE)],
            [$this->revision(version: 2)],
            [$first, $first],
            [$first, $this->revision(version: 3)],
            [$first, $this->revision(2, known: '2049-01-02T09:00:00Z')],
            [$first, $this->revision(2, recorded: '2049-01-02T10:30:00Z')],
            [$this->revision(instrument: null, state: 'withdrawn')],
        ] as $invalid) {
            try {
                $this->inspect($invalid);
                self::fail('Inconsistent history accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Inconsistent declared association history.', $exception->getMessage());
            }
        }
    }

    public function test_fingerprint_preserves_exact_identity_evidence_and_equivalent_instants(): void
    {
        $first = $this->revision();
        self::assertSame($first->fingerprint(), $this->revision(
            known: '2049-01-02T11:00:00+01:00', recorded: '2049-01-02T12:00:00+01:00')->fingerprint());
        self::assertNotSame($first->fingerprint(), $this->revision(instrument: 'synthetic-1')->fingerprint());
        self::assertNotSame($first->fingerprint(), $this->revision(digest: str_repeat('b', 64))->fingerprint());
        self::assertNotSame($first->fingerprint(), $this->revision(owner: 43)->fingerprint());
    }

    public function test_malformed_revision_is_rejected(): void
    {
        foreach ([
            fn () => $this->revision(effective: '2049-02-30'),
            fn () => $this->revision(recorded: '2049-01-02T09:00:00Z'),
            fn () => $this->revision(state: 'withdrawn'),
            fn () => $this->revision(instrument: null),
            fn () => $this->revision(digest: 'not-a-digest'),
        ] as $make) {
            try {
                $make();
                self::fail('Malformed revision accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid declared association revision.', $exception->getMessage());
            }
        }
    }
}
