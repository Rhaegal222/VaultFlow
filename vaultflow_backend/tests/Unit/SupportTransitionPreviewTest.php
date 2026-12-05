<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Support\SupportTransitionPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SupportTransitionPreviewTest extends TestCase
{
    public function test_every_state_pair_is_non_authoritative(): void
    {
        $states = ['open', 'in_progress', 'resolved', 'closed'];
        foreach ($states as $from) {
            foreach ($states as $to) {
                $result = SupportTransitionPreview::evaluate(17, 17, 'fixture', 'fixture', 2, 2, $from, $to);
                self::assertSame($from === $to ? 'unchanged' : 'policy_held', $result->disposition);
                self::assertSame($from === $to ? null : 3, $result->candidateRevision);
                self::assertFalse($result->grantsMutation());
            }
        }
    }

    public function test_foreign_scope_precedes_conflicts_and_invalid_evidence(): void
    {
        foreach ([[18, 'fixture'], [17, 'other'], [0, 'fixture']] as [$owner, $id]) {
            $result = SupportTransitionPreview::evaluate($owner, 17, $id, 'fixture', 1, 2, 'invalid', 'closed');
            self::assertSame('held', $result->disposition);
            self::assertNull($result->candidateRevision);
            self::assertFalse($result->grantsMutation());
        }
    }

    public function test_stale_future_and_overflow_revisions_never_grant(): void
    {
        foreach ([[1, 2, 'conflict'], [3, 2, 'conflict'], [PHP_INT_MAX, PHP_INT_MAX, 'held']] as [$expected, $current, $state]) {
            $result = SupportTransitionPreview::evaluate(17, 17, 'fixture', 'fixture', $expected, $current, 'open', 'closed');
            self::assertSame($state, $result->disposition);
            self::assertNull($result->candidateRevision);
            self::assertFalse($result->grantsMutation());
        }
    }

    public function test_invalid_revision_or_state_has_fixed_error(): void
    {
        foreach ([[0, 1, 'open', 'closed'], [1, 0, 'open', 'closed'], [1, 1, 'unknown', 'closed'], [1, 1, 'open', 'unknown']] as [$expected, $current, $from, $to]) {
            try {
                SupportTransitionPreview::evaluate(17, 17, 'fixture', 'fixture', $expected, $current, $from, $to);
                self::fail('Invalid evidence accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid support transition evidence.', $exception->getMessage());
            }
        }
    }
}
