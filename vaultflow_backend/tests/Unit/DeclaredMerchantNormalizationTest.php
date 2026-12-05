<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Accounting\DeclaredMerchantNormalization;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredMerchantNormalizationTest extends TestCase
{
    private function alias(string $descriptor, string $ref): array
    {
        return ['descriptor' => $descriptor, 'merchant_ref' => $ref];
    }

    public function test_explicit_alias_case_spaces_and_distinct_numeric_suffixes(): void
    {
        $service = new DeclaredMerchantNormalization();
        $aliases = [$this->alias('Vendor X 17', 'm-a'), $this->alias('VENDOR  X 17', 'm-a'),
            $this->alias('Vendor X 18', 'm-b'), $this->alias('007', 'm-c')];
        $result = $service->preview('e-1', '  vENDOR   x 17  ', 'rules-1', $aliases);
        self::assertSame('declared_alias_candidate', $result['status']);
        self::assertSame('m-a', $result['candidate_merchant_ref']);
        self::assertSame('e-1', $result['evidence_ref']);
        self::assertSame('rules-1', $result['declared_rule_version']);
        self::assertNull($result['verified_merchant_ref']);
        self::assertFalse($result['ownership_verified']);
        self::assertFalse($result['posting_authority']);
        self::assertSame($result, $service->preview('e-1', '  vENDOR   x 17  ', 'rules-1', array_reverse($aliases)));
        self::assertSame('m-b', $service->preview('e-2', 'Vendor X 18', 'rules-1', $aliases)['candidate_merchant_ref']);
        self::assertSame('m-c', $service->preview('e-3', '007', 'rules-1', $aliases)['candidate_merchant_ref']);
        foreach (['Vendor X 19', 'Vendor X-17', '7'] as $unknown) {
            $result = $service->preview('e-4', $unknown, 'rules-1', $aliases);
            self::assertSame('unmapped', $result['status']);
            self::assertNull($result['candidate_merchant_ref']);
        }
    }

    public function test_invalid_alias_scope_and_conflicting_normalization_fail_closed(): void
    {
        $service = new DeclaredMerchantNormalization();
        $a = $this->alias('Vendor X', 'm-a');
        foreach ([
            ['Vendor X', [$a, $this->alias(' VENDOR   X ', 'm-b')]],
            ['Unrelated', [$a, $this->alias(' VENDOR   X ', 'm-b')]],
            ['Vendor X', [$this->alias('Vendor X', '')]],
            ['Vendor X', [['descriptor' => 'Vendor X']]],
            ['Vendor X', array_fill(0, 501, $a)],
            ['Vendor X', ['non_list' => $a]],
            ['   ', [$a]],
            [str_repeat('X', 257), [$a]],
            ["Vendor\nX", [$a]],
            ["Vend\xC3\xA9r X", [$a]],
        ] as [$descriptor, $aliases]) {
            try {
                $service->preview('e-1', $descriptor, 'rules-1', $aliases);
                self::fail('Invalid alias mapping accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        self::assertSame('unmapped', $service->preview('e-1', 'Vendor X', 'rules-1', [])['status']);
    }
}
