<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Opportunities\DeclaredOpportunityDispatcher;
use App\Services\FinancialPlanning\Opportunities\DeclaredOpportunityEvent;
use App\Services\FinancialPlanning\Opportunities\DeclaredOpportunityHistory;
use App\Services\FinancialPlanning\Opportunities\DomainPlugin;
use App\Services\FinancialPlanning\Opportunities\OpportunityDefinition;
use App\Services\FinancialPlanning\Opportunities\OutcomeDimension;
use App\Services\FinancialPlanning\Opportunities\OutcomeEstimate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredOpportunityHistoryTest extends TestCase
{
    private function at(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function event(int $sequence = 1, string $effective = '2044-01-01',
        string $known = '2044-01-01', string $recorded = '2044-01-01T01:00:00Z',
        string $revision = 'r1', string $expiry = '2044-01-10', string $state = 'declared',
        int $owner = 42, ?string $eventId = null, string $terms = 'a'): DeclaredOpportunityEvent
    {
        $definition = $state === 'withdrawn' ? null : new OpportunityDefinition('synthetic-efficiency', 'synthetic-proposal',
            $revision, str_repeat($terms, 64), str_repeat('b', 64), str_repeat('c', 64), $this->at($effective),
            $this->at($expiry), $this->at('2044-02-01'), $this->at('2045-02-01'));
        return new DeclaredOpportunityEvent($owner, 'synthetic-efficiency', 'synthetic-proposal',
            $eventId ?? 'event-'.$sequence, $sequence, $state, $this->at($effective), $this->at($known),
            $this->at($recorded), str_repeat('d', 64), $definition);
    }

    private function inspect(array $events, string $asOf = '2044-01-05',
        string $known = '2044-01-05', string $recorded = '2044-01-05'): array
    {
        return (new DeclaredOpportunityHistory())->inspect(42, 'synthetic-efficiency', 'synthetic-proposal',
            $events, $this->at($asOf), $this->at($known), $this->at($recorded));
    }

    public function test_exact_replay_deduplicates_but_late_revision_requires_both_cutoffs(): void
    {
        $first = $this->event();
        $second = $this->event(2, '2044-01-02', '2044-01-03', '2044-01-04T01:00:00Z', 'r2', terms: 'e');
        $events = [$first, $first, $second, $first, $second];
        self::assertSame($first->fingerprint(), $this->inspect($events, known: '2044-01-02')['event_digest']);
        self::assertSame($first->fingerprint(), $this->inspect($events, recorded: '2044-01-04T00:59:59.999999Z')['event_digest']);
        self::assertSame($first->fingerprint(), $this->inspect($events, asOf: '2044-01-01')['event_digest']);
        $current = $this->inspect($events, recorded: '2044-01-04T01:00:00Z');
        self::assertSame($this->inspect([$first, $second]), $current);
        self::assertSame('r2', $current['revision']);
        self::assertSame('available', $current['lifecycle_status']);
        self::assertFalse($current['history_completeness_proven']);
        self::assertFalse($current['action_authority']);
    }

    public function test_expired_or_withdrawn_latest_revision_never_resurrects_prior_terms(): void
    {
        $first = $this->event();
        $second = $this->event(2, '2044-01-02', '2044-01-02', '2044-01-02T01:00:00Z', 'r2', '2044-01-03');
        $third = $this->event(3, '2044-01-04', '2044-01-04', '2044-01-04T01:00:00Z', state: 'withdrawn');
        self::assertSame('available', $this->inspect([$first, $second], asOf: '2044-01-03')['lifecycle_status']);
        self::assertSame('expired', $this->inspect([$first, $second])['lifecycle_status']);
        $withdrawn = $this->inspect([$first, $second, $third]);
        self::assertSame('withdrawn', $withdrawn['lifecycle_status']);
        self::assertNull($withdrawn['revision']);
        self::assertSame(3, $withdrawn['event_sequence']);
        self::assertSame('missing', $this->inspect([])['lifecycle_status']);
    }

    public function test_mixed_owner_conflicts_gaps_duplicate_revision_and_backdated_events_reject(): void
    {
        $first = $this->event();
        foreach ([
            [$this->event(owner: 43)],
            [$first, $this->event(terms: 'e')],
            [$first, $this->event(3, revision: 'r3')],
            [$first, $this->event(2)],
            [$first, $this->event(2, '2043-12-31', revision: 'r2')],
            [$this->event(state: 'withdrawn')],
            array_fill(0, 257, $first),
        ] as $events) {
            try {
                $this->inspect($events);
                self::fail('Inconsistent opportunity history accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('opportunity', $exception->getMessage());
            }
        }
    }

    public function test_pinned_current_revision_dispatches_but_changed_expired_or_withdrawn_does_not(): void
    {
        $plugin = new class implements DomainPlugin
        {
            public int $calls = 0;
            public function domain(): string { return 'synthetic-efficiency'; }
            public function estimate(OpportunityDefinition $definition, OutcomeDimension $dimension,
                DateTimeImmutable $asOf): OutcomeEstimate
            {
                $this->calls++;
                return new OutcomeEstimate($definition, $dimension, $asOf, 0, 0, 0);
            }
        };
        $dispatcher = new DeclaredOpportunityDispatcher([['domain' => 'synthetic-efficiency', 'version' => 'v1', 'plugin' => $plugin]]);
        $first = $this->event();
        $second = $this->event(2, '2044-01-02', '2044-01-02', '2044-01-02T01:00:00Z', 'r2', '2044-01-06');
        $withdrawn = $this->event(3, '2044-01-04', '2044-01-04', '2044-01-04T01:00:00Z', state: 'withdrawn');
        $run = fn (array $events, string $pin, string $asOf = '2044-01-05') => (new DeclaredOpportunityHistory())->evaluate(
            42, 'synthetic-efficiency', 'synthetic-proposal', $events, $this->at($asOf), $this->at($asOf), $this->at($asOf),
            $pin, new OutcomeDimension('time-saved', 'hours', null, 0, 'higher', 'm1', str_repeat('e', 64)), 'v1', $dispatcher);
        $stale = $run([$first, $second], $first->fingerprint());
        self::assertSame('revision_mismatch', $stale['evaluation_status']);
        self::assertNull($stale['evaluation']);
        self::assertSame('not_available', $run([$first, $second, $withdrawn], $withdrawn->fingerprint())['evaluation_status']);
        self::assertSame('not_available', $run([$first, $second], $second->fingerprint(), '2044-01-07')['evaluation_status']);
        self::assertSame(0, $plugin->calls);
        $valid = $run([$first, $second], $second->fingerprint());
        self::assertSame('held_evaluation', $valid['evaluation_status']);
        self::assertSame('0', $valid['evaluation']['range']['central']);
        self::assertFalse($valid['qualified']);
        self::assertFalse($valid['evaluation']['action_authority']);
        self::assertSame(1, $plugin->calls);
    }
}
