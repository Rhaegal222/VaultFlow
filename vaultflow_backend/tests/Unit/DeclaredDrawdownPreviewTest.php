<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Contributions\DeclaredDrawdownPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredDrawdownPreviewTest extends TestCase
{
    public function test_exact_threshold_and_large_ticks_without_rounding(): void
    {
        $service = new DeclaredDrawdownPreview();
        foreach ([
            ['9500', '10000', 500, true],
            ['9501', '10000', 500, false],
            ['9499', '10000', 500, true],
            ['9007199254740992', '9007199254740993', 1, false],
            ['1', '9999999999999999', 10000, false],
            ['7', '7', 0, true],
            ['7', '7', 1, false],
        ] as [$price, $high, $threshold, $expected]) {
            $result = $service->inspect($price, $high, $threshold, true, true, true);
            self::assertSame($expected, $result['declared_threshold_met']);
            self::assertSame('declared_only', $result['status']);
            self::assertSame($high, $result['declared_drawdown_denominator']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['market_evidence_verified']);
            self::assertFalse($result['action_authority']);
            self::assertNull($result['eligible']);
            self::assertNull($result['proposed_extra_minor']);
        }
        self::assertSame('1', $service->inspect('9007199254740992', '9007199254740993',
            1, true, true, true)['declared_drawdown_numerator']);
    }

    public function test_missing_incompatible_or_stale_evidence_never_becomes_zero(): void
    {
        $service = new DeclaredDrawdownPreview();
        foreach ([
            [null, '10', true, true, true],
            ['9', null, true, true, true],
            ['9', '10', false, true, true],
            ['9', '10', true, false, true],
            ['9', '10', true, true, false],
            ['9', '10', null, true, true],
            ['9', '10', true, null, true],
            ['9', '10', true, true, null],
        ] as [$price, $high, $comparable, $complete, $fresh]) {
            $result = $service->inspect($price, $high, 100, $comparable, $complete, $fresh);
            self::assertSame('unknown', $result['status']);
            self::assertNull($result['declared_drawdown_numerator']);
            self::assertNull($result['declared_drawdown_denominator']);
            self::assertNull($result['declared_threshold_met']);
            self::assertFalse($result['action_authority']);
        }
        $result = $service->inspect('11', '10', 100, true, true, true);
        self::assertSame('inconsistent_high', $result['status']);
        self::assertNull($result['declared_drawdown_numerator']);
        self::assertNull($result['declared_threshold_met']);
        $result = $service->inspect('9', '10', null, true, true, true);
        self::assertSame('1', $result['declared_drawdown_numerator']);
        self::assertNull($result['declared_threshold_met']);
    }

    public function test_invalid_literals_and_thresholds_are_rejected(): void
    {
        $service = new DeclaredDrawdownPreview();
        foreach ([
            ['0', '10', 1], ['-1', '10', 1], ['01', '10', 1],
            ['1.5', '10', 1], ['1e2', '10', 1], ["1\n", '10', 1],
            ['10000000000000000', '10', 1], ['1', '0', 1],
            ['1', '10', -1], ['1', '10', 10001],
        ] as [$price, $high, $threshold]) {
            try {
                $service->inspect($price, $high, $threshold, true, true, true);
                self::fail('Invalid declared drawdown accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringStartsWith('Invalid declared', $exception->getMessage());
            }
        }
    }
}
