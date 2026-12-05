<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\Accounting\PrincipalPaymentPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PrincipalPaymentPreviewTest extends TestCase
{
    private function money(int $minor, string $currency = 'EUR', int $scale = 2): MinorAmount
    {
        return new MinorAmount($minor, $currency, $scale);
    }

    public function test_declared_partial_payment_separates_principal_interest_and_fees(): void
    {
        $service = new PrincipalPaymentPreview();
        foreach (['debt', 'receivable'] as $direction) {
            $result = $service->preview($direction, '2044-02-29', $this->money(137),
                $this->money(43), $this->money(29), $this->money(11), $this->money(3));
            self::assertSame($direction, $result['direction']);
            self::assertSame('108', $result['preview_remaining_principal_minor']);
            self::assertSame('29', $result['declared_principal_minor']);
            self::assertSame('11', $result['declared_interest_minor']);
            self::assertSame('3', $result['declared_fees_minor']);
            self::assertNull($result['verified_outstanding_principal_minor']);
            self::assertNull($result['realized_interest_minor']);
            self::assertNull($result['actual_cash_flow_minor']);
            self::assertFalse($result['ownership_verified']);
            self::assertFalse($result['posting_authority']);
        }
    }

    public function test_interest_only_and_full_principal_payment_preserve_exact_values(): void
    {
        $service = new PrincipalPaymentPreview();
        $interest = $service->preview('debt', '2044-03-01', $this->money(137),
            $this->money(11), $this->money(0), $this->money(11), $this->money(0));
        self::assertSame('137', $interest['preview_remaining_principal_minor']);
        $full = $service->preview('receivable', '2044-03-01', $this->money(PHP_INT_MAX),
            $this->money(PHP_INT_MAX), $this->money(PHP_INT_MAX), $this->money(0), $this->money(0));
        self::assertSame('0', $full['preview_remaining_principal_minor']);
        self::assertSame((string) PHP_INT_MAX, $full['declared_payment_minor']);
        self::assertNull($full['verified_outstanding_principal_minor']);
    }

    public function test_invalid_or_unallocated_components_are_rejected_without_inferred_policy(): void
    {
        $service = new PrincipalPaymentPreview();
        $z = $this->money(0);
        $one = $this->money(1);
        $two = $this->money(2);
        foreach ([
            ['unknown', '2044-03-01', $one, $one, $one, $z, $z],
            ['debt', '2043-02-29', $one, $one, $one, $z, $z],
            ['debt', '2044-03-01', $one, $z, $z, $z, $z],
            ['debt', '2044-03-01', $this->money(-1), $one, $z, $one, $z],
            ['debt', '2044-03-01', $one, $two, $two, $z, $z],
            ['debt', '2044-03-01', $two, $two, $one, $z, $z],
            ['debt', '2044-03-01', $two, $one, $two, $this->money(-1), $z],
            ['debt', '2044-03-01', $two, $one, $this->money(1, 'USD'), $z, $z],
            ['debt', '2044-03-01', $two, $one, $one, $this->money(0, 'EUR', 3), $z],
            ['debt', '2044-03-01', $this->money(PHP_INT_MAX), $this->money(PHP_INT_MAX),
                $this->money(PHP_INT_MAX), $one, $z],
        ] as $args) {
            try {
                $service->preview(...$args);
                self::fail('Invalid payment accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }
}
