<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Entitlement\EntitlementEventIdentity;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EntitlementEventIdentityTest extends TestCase
{
    private function event(string $id = 'event-2', int $sequence = 2,
        string $digest = 'a', int $owner = 17, string $stream = 'synthetic-stream'): EntitlementEventIdentity
    {
        return new EntitlementEventIdentity($owner, $stream, $id, $sequence, str_repeat($digest, 64));
    }

    public function test_ordering_and_replay_are_non_authoritative(): void
    {
        $head = $this->event();
        foreach ([
            [$this->event('event-3', 3), null, 'candidate'],
            [$this->event(), null, 'replay'],
            [$this->event('event-2', 2, 'b'), null, 'conflict'],
            [$this->event('event-2', 3), null, 'conflict'],
            [$this->event('event-1', 1), null, 'stale'],
            [$this->event('event-1', 1), $this->event('event-1', 1), 'replay'],
            [$this->event('event-1', 1, 'b'), $this->event('event-1', 1), 'conflict'],
            [$this->event('other', 2), null, 'conflict'],
            [$this->event('event-4', 4), null, 'held'],
        ] as [$incoming, $retained, $expected]) {
            self::assertSame($expected, $incoming->classify(17, 'synthetic-stream', $head, $retained));
            self::assertFalse($incoming->grantsAccess());
        }
    }

    public function test_missing_or_inconsistent_history_and_scope_hold(): void
    {
        $head = $this->event();
        $incoming = $this->event('event-3', 3);
        foreach ([
            [18, 'synthetic-stream', $head, null],
            [17, 'other-stream', $head, null],
            [17, 'synthetic-stream', null, null],
            [17, 'synthetic-stream', $this->event(owner: 18), null],
            [17, 'synthetic-stream', $this->event(stream: 'other-stream'), null],
            [17, 'synthetic-stream', $head, $this->event('unrelated', 1)],
            [17, 'synthetic-stream', $head, $incoming],
            [17, 'synthetic-stream', $head, $this->event('event-3', 2)],
            [17, 'synthetic-stream', null, $incoming],
            [17, 'synthetic-stream', $head, $this->event('event-3', 1, owner: 18)],
        ] as [$owner, $stream, $prior, $retained]) {
            self::assertSame('held', $incoming->classify($owner, $stream, $prior, $retained));
        }
        $max = $this->event('max', PHP_INT_MAX);
        self::assertSame('candidate', $max->classify(17, 'synthetic-stream', $this->event('prior', PHP_INT_MAX - 1), null));
        self::assertSame('replay', $max->classify(17, 'synthetic-stream', $max, null));
    }

    public function test_invalid_identity_is_rejected_without_echo(): void
    {
        foreach ([
            [0, 'stream', 'event', 1, str_repeat('a', 64)],
            [17, '', 'event', 1, str_repeat('a', 64)],
            [17, 'stream', "bad\nid", 1, str_repeat('a', 64)],
            [17, 'stream', 'event', 0, str_repeat('a', 64)],
            [17, 'stream', 'event', 1, str_repeat('A', 64)],
            [17, 'stream', str_repeat('x', 129), 1, str_repeat('a', 64)],
        ] as $arguments) {
            try {
                new EntitlementEventIdentity(...$arguments);
                self::fail('Invalid event identity accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid entitlement event identity.', $exception->getMessage());
            }
        }
    }
}
