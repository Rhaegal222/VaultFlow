<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\DailyBarBacktester;
use App\Trading\Application\Backtesting\DeclaredBacktestSnapshot;
use App\Trading\Domain\Risk\RiskGate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredBacktestSnapshotTest extends TestCase
{
    private function at(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function fixture(): array
    {
        $rows = [];
        foreach ([['2020-03-02', 100, 105], ['2020-03-03', 110, 115], ['2020-03-04', 120, 125]] as [$day, $open, $close]) {
            $rows[] = ['instrument' => 'synthetic-instrument', 'source' => 'synthetic-source', 'revision' => 'v1',
                'date' => $day, 'open_cents' => $open, 'close_cents' => $close,
                'open_at' => $this->at($day.'T09:00:00Z'), 'close_at' => $this->at($day.'T16:00:00Z'),
                'known_at' => $this->at($day.'T16:01:00Z'), 'recorded_at' => $this->at('2020-03-05T00:00:00Z')];
        }
        $asOf = $this->at('2020-03-05T00:00:00Z');
        $prefixes = (new DeclaredBacktestSnapshot())->prefixes($rows, $asOf)['prefixes'];
        $signals = [
            0 => ['signal' => 'ENTER_LONG', 'cutoff' => $rows[0]['known_at'], 'valid_until' => $rows[1]['open_at'], 'prefix_digest' => $prefixes[0]],
            1 => ['signal' => 'EXIT_LONG', 'cutoff' => $rows[1]['known_at'], 'valid_until' => $rows[2]['open_at'], 'prefix_digest' => $prefixes[1]],
        ];

        return [$rows, $signals, $asOf];
    }

    private function policy(): array
    {
        return ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000];
    }

    public function test_declared_temporal_path_preserves_next_open_and_never_grants_authority(): void
    {
        [$rows, $signals, $asOf] = $this->fixture();
        $engine = new DailyBarBacktester();
        $result = $engine->runPointInTimeDiagnostic($rows, $signals, $asOf, 1000, 0, $this->policy());
        self::assertSame('declared_temporal_consistency', $result['evidence_status']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['risk_gate_authorized']);
        self::assertFalse($result['execution_authority']);
        self::assertSame([110, 120], array_column($result['fills'], 'price_cents'));
        self::assertSame(['2020-03-03', '2020-03-04'], array_column($result['fills'], 'date'));
        self::assertSame($result, $engine->runPointInTimeDiagnostic($rows, array_reverse($signals, true), $asOf, 1000, 0, $this->policy()));
        $legacy = $engine->run(array_map(static fn ($row) => array_intersect_key($row, array_flip(['date', 'open_cents', 'close_cents'])), $rows),
            [0 => 'ENTER_LONG', 1 => 'EXIT_LONG'], 1000, 0, $this->policy());
        self::assertSame('unverified_declared_data', $legacy['evidence_status']);
        self::assertFalse($legacy['qualified']);
        self::assertSame($legacy['fills'], $result['fills']);
    }

    public function test_missing_future_expired_changed_and_mixed_evidence_fail_before_simulation(): void
    {
        [$rows, $signals, $asOf] = $this->fixture();
        $cases = [];
        $bad = $signals; unset($bad[0]['prefix_digest']); $cases[] = [$rows, $bad, $asOf];
        $bad = $signals; $bad[0]['cutoff'] = $this->at('2020-03-02T16:00:59.999999Z'); $cases[] = [$rows, $bad, $asOf];
        $bad = $signals; $bad[0]['cutoff'] = $rows[1]['open_at']; $cases[] = [$rows, $bad, $asOf];
        $bad = $signals; $bad[0]['valid_until'] = $this->at('2020-03-03T08:59:59.999999Z'); $cases[] = [$rows, $bad, $asOf];
        $bad = $rows; $bad[0]['revision'] = 'v2'; $cases[] = [$bad, $signals, $asOf];
        $bad = $rows; $bad[0]['close_cents']++; $cases[] = [$bad, $signals, $asOf];
        $bad = $rows; $bad[1]['instrument'] = 'other'; $cases[] = [$bad, $signals, $asOf];
        $bad = $rows; unset($bad[0]['known_at']); $cases[] = [$bad, $signals, $asOf];
        $cases[] = [$rows, $signals, $this->at('2020-03-04T23:59:59.999999Z')];
        foreach ($cases as [$bars, $pinned, $cutoff]) {
            try {
                (new DailyBarBacktester())->runPointInTimeDiagnostic($bars, $pinned, $cutoff, 1000, 0, $this->policy());
                self::fail('Inconsistent declared evidence accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function test_ordinary_gate_is_unchanged_and_diagnostic_gate_cannot_authorize_orders(): void
    {
        $gate = new RiskGate();
        $account = ['equity_cents' => 1000, 'liquid_reserve_cents' => 1000, 'current_exposure_cents' => 0];
        $order = ['mode' => 'BACKTEST', 'notional_cents' => 100, 'cash_required_cents' => 100];
        self::assertFalse($gate->assess($account, $order, $this->policy())['allowed']);
        $diagnostic = $gate->assessDiagnosticBacktest($account, $order, $this->policy());
        self::assertTrue($diagnostic['simulation_allowed']);
        self::assertFalse($diagnostic['risk_gate_authorized']);
        self::assertContains('instrument_unverified', $diagnostic['evidence_reasons']);
        self::assertContains('market_data_stale', $diagnostic['evidence_reasons']);
        $policy = $this->policy();
        $policy['minimum_reserve_cents'] = 950;
        self::assertFalse($gate->assessDiagnosticBacktest($account, $order, $policy)['simulation_allowed']);
        $order['mode'] = 'PAPER';
        $this->expectException(InvalidArgumentException::class);
        $gate->assessDiagnosticBacktest($account, $order, $this->policy());
    }
}
