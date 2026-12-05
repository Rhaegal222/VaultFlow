<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Entitlement\EntitlementWindowPreview;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class EntitlementWindowPreviewTest extends TestCase
{
    private function instant(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable('2044-03-01T'.$time.'Z');
    }

    public function test_exact_start_and_fresh_observation_are_compatible_but_never_grant(): void
    {
        $now = $this->instant('12:00:00.000000');
        $end = $this->instant('12:00:00.000001');
        $preview = EntitlementWindowPreview::evaluate(17, 17, $now, $now, $end, $now, $end);
        self::assertTrue($preview->temporallyCompatible);
        self::assertFalse($preview->grantsAccess());
    }

    public function test_expiry_staleness_future_start_and_future_observation_fail_closed(): void
    {
        $before = $this->instant('11:59:59.999999');
        $now = $this->instant('12:00:00.000000');
        $after = $this->instant('12:00:00.000001');
        foreach ([
            [$before, $now, $before, $after],
            [$before, $before, $before, $after],
            [$before, $after, $before, $now],
            [$before, $after, $before, $before],
            [$after, $after, $before, $after],
            [$before, $after, $after, $after],
        ] as [$start, $expiry, $observed, $freshUntil]) {
            $preview = EntitlementWindowPreview::evaluate(17, 17, $now, $start, $expiry, $observed, $freshUntil);
            self::assertFalse($preview->temporallyCompatible);
            self::assertFalse($preview->grantsAccess());
        }
    }

    public function test_missing_evidence_and_foreign_owner_never_grant(): void
    {
        $now = $this->instant('12:00:00.000000');
        $end = $this->instant('12:00:00.000001');
        foreach ([
            [17, 18, $now, $end, $now, $end],
            [0, 0, $now, $end, $now, $end],
            [17, 17, null, $end, $now, $end],
            [17, 17, $now, null, $now, $end],
            [17, 17, $now, $end, null, $end],
            [17, 17, $now, $end, $now, null],
        ] as [$owner, $evidenceOwner, $start, $expiry, $observed, $freshUntil]) {
            $preview = EntitlementWindowPreview::evaluate($owner, $evidenceOwner, $now, $start, $expiry, $observed, $freshUntil);
            self::assertFalse($preview->temporallyCompatible);
            self::assertFalse($preview->grantsAccess());
        }
    }
}
