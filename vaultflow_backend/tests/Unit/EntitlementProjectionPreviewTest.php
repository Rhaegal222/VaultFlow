<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Entitlement\EntitlementEventIdentity;
use App\Data\Entitlement\EntitlementProjectionPreview;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class EntitlementProjectionPreviewTest extends TestCase
{
    private function event(int $sequence, int $owner = 17): EntitlementEventIdentity
    {
        return new EntitlementEventIdentity($owner, 'fixture', 'event-'.$sequence, $sequence, str_repeat('a', 64));
    }

    private function project(?EntitlementEventIdentity $event, ?string $state,
        ?DateTimeImmutable $expiry, ?EntitlementEventIdentity $retained = null): EntitlementProjectionPreview
    {
        $now = new DateTimeImmutable('2044-03-01T12:00:00Z');

        return EntitlementProjectionPreview::evaluate(
            17, 'fixture', $this->event(2), $retained, $event, $state,
            $now, $now, $expiry, $now, $now->modify('+1 second'),
        );
    }

    public function test_active_compatible_declaration_never_becomes_verified(): void
    {
        $result = $this->project($this->event(3), 'active', new DateTimeImmutable('2044-03-01T12:00:01Z'));
        self::assertSame('active', $result->declaredState);
        self::assertSame('candidate', $result->disposition);
        self::assertNull($result->verifiedState());
        self::assertFalse($result->grantsAccess());
    }

    public function test_unknown_outage_cancellation_revocation_and_expiry_remain_held(): void
    {
        $end = new DateTimeImmutable('2044-03-01T12:00:01Z');
        foreach ([
            [null, null, $end, null],
            [$this->event(3), null, $end, null],
            [$this->event(3), 'unknown', $end, null],
            [$this->event(3), 'cancelled', $end, 'cancelled'],
            [$this->event(3), 'revoked', $end, 'revoked'],
            [$this->event(3), 'active', null, 'active'],
            [$this->event(3), 'active', new DateTimeImmutable('2044-03-01T12:00:00Z'), 'active'],
        ] as [$event, $state, $expiry, $declared]) {
            $result = $this->project($event, $state, $expiry);
            self::assertSame($declared, $result->declaredState);
            self::assertSame('held', $result->disposition);
            self::assertNull($result->verifiedState());
            self::assertFalse($result->grantsAccess());
        }
    }

    public function test_old_replayed_conflicting_and_foreign_events_cannot_project_state(): void
    {
        $end = new DateTimeImmutable('2044-03-01T12:00:01Z');
        foreach ([
            [$this->event(1), null, 'stale'],
            [$this->event(2), null, 'replay'],
            [$this->event(1), $this->event(1), 'replay'],
            [new EntitlementEventIdentity(17, 'fixture', 'event-2', 2, str_repeat('b', 64)), null, 'conflict'],
            [$this->event(4), null, 'held'],
            [$this->event(3, 18), null, 'held'],
        ] as [$event, $retained, $expected]) {
            $result = $this->project($event, 'active', $end, $retained);
            self::assertNull($result->declaredState);
            self::assertSame($expected, $result->disposition);
            self::assertNull($result->verifiedState());
            self::assertFalse($result->grantsAccess());
        }
    }
}
