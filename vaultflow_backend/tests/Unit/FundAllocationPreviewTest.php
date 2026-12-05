<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\Accounting\FundAllocationPreview;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class FundAllocationPreviewTest extends TestCase
{
    private function entry(string $fund, string $source, ?string $destination, int $minor): array
    {
        return ['entry_id' => (string) Str::uuid(), 'fund_id' => $fund, 'month' => '2025-11',
            'mode' => $destination === null ? 'reservation' : 'transfer',
            'source_asset_id' => $source, 'destination_asset_id' => $destination,
            'amount' => new MinorAmount($minor, 'EUR', 2)];
    }

    public function test_partial_entries_share_one_period_without_conflating_transfer_and_reservation(): void
    {
        $fund = (string) Str::uuid();
        $source = (string) Str::uuid();
        $destination = (string) Str::uuid();
        $entries = [$this->entry($fund, $source, $destination, 37),
            $this->entry($fund, $source, null, 19), $this->entry($fund, $source, null, 11)];
        $preview = new FundAllocationPreview();
        $target = new MinorAmount(101, 'EUR', 2);
        $result = $preview->summarize($fund, '2025-11', $target, $entries, true);
        self::assertSame('37', $result['declared_transfer_subtotal_minor']);
        self::assertSame('30', $result['declared_reservation_subtotal_minor']);
        self::assertSame('67', $result['declared_total_minor']);
        self::assertSame('34', $result['declared_target_gap_minor']);
        self::assertSame(3, $result['entry_count']);
        self::assertSame($result, $preview->summarize($fund, '2025-11', $target, array_reverse($entries), true));
        foreach (['actual_allocated_minor', 'available_liquidity_minor', 'net_worth_adjustment_minor'] as $field) {
            self::assertNull($result[$field]);
        }
        foreach (['ownership_verified', 'posting_authority', 'reservation_authority'] as $field) {
            self::assertFalse($result[$field]);
        }
    }

    public function test_unknown_empty_zero_and_large_exact_declared_totals_remain_distinct(): void
    {
        $fund = (string) Str::uuid();
        $source = (string) Str::uuid();
        $preview = new FundAllocationPreview();
        $target = new MinorAmount(0, 'EUR', 2);
        $unknown = $preview->summarize($fund, '2025-11', $target, [], false);
        self::assertSame('0', $unknown['declared_entry_subtotal_minor']);
        self::assertNull($unknown['declared_total_minor']);
        self::assertNull($unknown['declared_target_gap_minor']);
        $empty = $preview->summarize($fund, '2025-11', $target, [], true);
        self::assertSame('0', $empty['declared_total_minor']);
        self::assertSame('0', $empty['declared_target_gap_minor']);
        $entries = [$this->entry($fund, $source, null, PHP_INT_MAX), $this->entry($fund, $source, null, 1)];
        $large = $preview->summarize($fund, '2025-11', $target, $entries, true);
        self::assertSame(bcadd((string) PHP_INT_MAX, '1', 0), $large['declared_total_minor']);
        self::assertSame('-'.$large['declared_total_minor'], $large['declared_target_gap_minor']);
        self::assertNull($large['actual_allocated_minor']);
        $partial = $preview->summarize($fund, '2025-11', $target, $entries, false);
        self::assertSame($large['declared_total_minor'], $partial['declared_entry_subtotal_minor']);
        self::assertNull($partial['declared_total_minor']);
    }

    public function test_duplicate_scope_invalid_denomination_and_mode_are_rejected(): void
    {
        $fund = (string) Str::uuid();
        $source = (string) Str::uuid();
        $target = new MinorAmount(101, 'EUR', 2);
        $entry = $this->entry($fund, $source, null, 19);
        $preview = new FundAllocationPreview();
        foreach ([
            [$entry, $entry],
            [array_replace($entry, ['fund_id' => (string) Str::uuid()])],
            [array_replace($entry, ['month' => '2025-12'])],
            [array_replace($entry, ['amount' => new MinorAmount(19, 'USD', 2)])],
            [array_replace($entry, ['amount' => new MinorAmount(19, 'EUR', 3)])],
            [array_replace($entry, ['amount' => new MinorAmount(0, 'EUR', 2)])],
            [array_replace($entry, ['source_asset_id' => null])],
            [array_replace($entry, ['destination_asset_id' => (string) Str::uuid()])],
            [array_replace($entry, ['mode' => 'transfer'])],
            [array_replace($entry, ['mode' => 'transfer', 'destination_asset_id' => $source])],
            [array_replace($entry, ['mode' => 'unknown'])],
            [array_replace($entry, ['verified' => true])],
        ] as $invalid) {
            try {
                $preview->summarize($fund, '2025-11', $target, $invalid, true);
                self::fail('Invalid fund declaration accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertNotSame('', $error->getMessage());
            }
        }
    }
}
