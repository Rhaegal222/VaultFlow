<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\GeneratedTrendBacktest;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GeneratedTrendBacktestTest extends TestCase
{
    private function at(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function fixture(): array
    {
        $rows = [];
        foreach ([100, 100, 120, 80, 90] as $i => $close) {
            $day = '2020-03-0'.($i + 2);
            $rows[] = ['instrument' => 'synthetic-instrument', 'source' => 'synthetic-source', 'revision' => 'v1',
                'date' => $day, 'open_cents' => 100, 'close_cents' => $close,
                'open_at' => $this->at($day.'T09:00:00Z'), 'close_at' => $this->at($day.'T16:00:00Z'),
                'known_at' => $this->at($day.'T16:01:00Z'), 'recorded_at' => $this->at('2020-03-08T00:00:00Z')];
        }
        $schedule = [];
        foreach ([2, 3] as $i) {
            $schedule[$i] = ['cutoff' => $rows[$i]['known_at'], 'valid_until' => $rows[$i + 1]['open_at']];
        }

        return [$rows, $schedule, $this->at('2020-03-08T00:00:00Z')];
    }

    private function policy(): array
    {
        return ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000];
    }

    public function test_generator_yields_before_requesting_future_closes_and_matches_prefixes(): void
    {
        $prices = [100, 100, 120, 80, 90];
        $strategy = new MovingAverageTrendStrategy();
        $read = 0;
        $stream = (static function () use ($prices, &$read): \Generator {
            foreach ($prices as $i => $price) {
                $read++;
                yield $i => $price;
            }
        })();
        $all = $strategy->generate($prices, 2, 3);
        foreach ($strategy->generateIncrementally($stream, 2, 3) as $i => $signal) {
            self::assertSame($i + 1, $read);
            self::assertSame($all[$i], $signal);
            self::assertSame($signal, $strategy->generate(array_slice($prices, 0, $i + 1), 2, 3)[$i]);
        }
    }

    public function test_generated_path_is_repeatable_and_future_changes_do_not_change_earlier_decision(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $engine = new GeneratedTrendBacktest();
        $run = fn ($e, $s, $cash = 1000) => $engine->run($e, $s, $cutoff, 2, 3, $cash, 0, $this->policy());
        $original = $run($rows, $schedule);
        self::assertSame('ENTER_LONG', $original['generated_signals'][2]['signal']);
        self::assertSame('EXIT_LONG', $original['generated_signals'][3]['signal']);
        self::assertSame(['2020-03-05', '2020-03-06'], array_column($original['fills'], 'date'));
        self::assertSame($original, $run($rows, array_reverse($schedule, true)));
        self::assertFalse($original['qualified']);
        self::assertFalse($original['execution_authority']);
        self::assertNotSame($original['run_input_digest'], $run($rows, $schedule, 1001)['run_input_digest']);
        $changed = $rows;
        $changed[3]['close_cents'] = 300;
        $later = $run($changed, $schedule);
        self::assertSame($original['generated_signals'][2], $later['generated_signals'][2]);
        self::assertNotSame($original['generated_signals'][3], $later['generated_signals'][3]);
        self::assertNotSame($original['run_input_digest'], $later['run_input_digest']);
        $changed = $rows;
        $changed[4]['close_cents'] = 200;
        self::assertSame($original['generated_signals'], $run($changed, $schedule)['generated_signals']);
    }

    public function test_missing_extra_forged_and_temporally_invalid_schedule_is_rejected(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $cases = [];
        $bad = $schedule; unset($bad[2]); $cases[] = $bad;
        $bad = $schedule; $bad[4] = $bad[3]; $cases[] = $bad;
        $bad = $schedule; $bad[2]['signal'] = 'EXIT_LONG'; $cases[] = $bad;
        $bad = $schedule; $bad[2]['cutoff'] = $this->at('2020-03-04T16:00:59.999999Z'); $cases[] = $bad;
        $bad = $schedule; $bad[2]['cutoff'] = $rows[3]['open_at']; $cases[] = $bad;
        $bad = $schedule; $bad[2]['valid_until'] = $this->at('2020-03-05T08:59:59.999999Z'); $cases[] = $bad;
        foreach ($cases as $bad) {
            try {
                (new GeneratedTrendBacktest())->run($rows, $bad, $cutoff, 2, 3, 1000, 0, $this->policy());
                self::fail('Invalid decision schedule accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        $noSignal = (new GeneratedTrendBacktest())->run($rows, [], $cutoff, 3, 5, 1000, 0, $this->policy());
        self::assertSame([], $noSignal['generated_signals']);
        self::assertSame([], $noSignal['fills']);
        self::assertFalse($noSignal['qualified']);
    }
}
