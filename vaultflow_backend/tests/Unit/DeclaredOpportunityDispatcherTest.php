<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Opportunities\DeclaredOpportunityDispatcher;
use App\Services\FinancialPlanning\Opportunities\DomainPlugin;
use App\Services\FinancialPlanning\Opportunities\OpportunityDefinition;
use App\Services\FinancialPlanning\Opportunities\OutcomeDimension;
use App\Services\FinancialPlanning\Opportunities\OutcomeEstimate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DeclaredOpportunityDispatcherTest extends TestCase
{
    private function definition(array $evidence = [], string $id = 'synthetic-a'): OpportunityDefinition
    {
        return new OpportunityDefinition('synthetic-efficiency', $id, 'r1', str_repeat('a', 64),
            str_repeat('b', 64), str_repeat('c', 64), new DateTimeImmutable('2042-01-01T00:00:00Z'),
            new DateTimeImmutable('2042-01-02T00:00:00Z'), new DateTimeImmutable('2042-01-03T00:00:00Z'),
            new DateTimeImmutable('2043-01-03T00:00:00Z'), $evidence);
    }

    private function dimension(): OutcomeDimension
    {
        return new OutcomeDimension('time-saved', 'hours', null, 2, 'higher', 'm1', str_repeat('d', 64));
    }

    private function plugin(string $mode = 'normal'): DomainPlugin
    {
        return new class($mode) implements DomainPlugin
        {
            public int $calls = 0;

            public function __construct(private string $mode) {}

            public function domain(): string
            {
                return 'synthetic-efficiency';
            }

            public function estimate(OpportunityDefinition $definition, OutcomeDimension $dimension,
                DateTimeImmutable $asOf): OutcomeEstimate
            {
                $this->calls++;
                if ($this->mode === 'throw') {
                    throw new RuntimeException('synthetic internal marker');
                }
                if ($this->mode === 'definition') {
                    $definition = clone $definition;
                }
                if ($this->mode === 'dimension') {
                    $dimension = clone $dimension;
                }
                if ($this->mode === 'time') {
                    $asOf = $asOf->modify('+1 microsecond');
                }
                if ($this->mode === 'unknown') {
                    return new OutcomeEstimate($definition, $dimension, $asOf, null, null, null);
                }
                return new OutcomeEstimate($definition, $dimension, $asOf, 0, 9007199254740993, PHP_INT_MAX);
            }
        };
    }

    private function registry(DomainPlugin $plugin): DeclaredOpportunityDispatcher
    {
        return new DeclaredOpportunityDispatcher([
            ['domain' => 'synthetic-efficiency', 'version' => 'v1', 'plugin' => $plugin],
        ]);
    }

    public function test_exact_dispatch_preserves_precision_and_binds_canonical_input_and_result(): void
    {
        $plugin = $this->plugin();
        $registry = $this->registry($plugin);
        $a = str_repeat('e', 64);
        $b = str_repeat('f', 64);
        $asOf = new DateTimeImmutable('2042-01-01T12:00:00Z');
        $first = $registry->evaluate($this->definition([$b, $a]), $this->dimension(), 'v1', $asOf);
        self::assertSame(['lower' => '0', 'central' => '9007199254740993', 'upper' => (string) PHP_INT_MAX], $first['range']);
        self::assertSame('declared_outcome', $first['reason']);
        self::assertSame('held', $first['status']);
        self::assertFalse($first['qualified']);
        self::assertFalse($first['action_authority']);
        self::assertFalse($first['provenance_verified']);
        $second = $registry->evaluate($this->definition([$b, $a]), $this->dimension(), 'v1',
            new DateTimeImmutable('2042-01-01T13:00:00+01:00'));
        self::assertSame($first, $second);
        $reordered = $registry->evaluate($this->definition([$a, $b]), $this->dimension(), 'v1', $asOf);
        self::assertNotSame($first['result_digest'], $reordered['result_digest']);
        self::assertSame([$b, $a], $first['input']['evidence_digests']);
        $changed = $registry->evaluate($this->definition([$a, $b], 'synthetic-b'), $this->dimension(), 'v1', $asOf);
        self::assertNotSame($first['result_digest'], $changed['result_digest']);
        $payload = $first;
        unset($payload['result_digest']);
        self::assertSame(hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR)), $first['result_digest']);
    }

    public function test_missing_version_and_expired_definition_do_not_invoke_plugin(): void
    {
        $plugin = $this->plugin();
        $registry = $this->registry($plugin);
        $definition = $this->definition();
        $dimension = $this->dimension();
        $missing = $registry->evaluate($definition, $dimension, 'v2', new DateTimeImmutable('2042-01-01T12:00:00Z'));
        $expired = $registry->evaluate($definition, $dimension, 'v1', new DateTimeImmutable('2042-01-02T00:00:00.000001Z'));
        $early = $registry->evaluate($definition, $dimension, 'v1', new DateTimeImmutable('2041-12-31T23:59:59Z'));
        self::assertSame('plugin_unavailable', $missing['reason']);
        self::assertSame('outside_availability', $expired['reason']);
        self::assertSame('outside_availability', $early['reason']);
        self::assertNull($missing['range']);
        self::assertNull($expired['range']);
        self::assertSame(0, $plugin->calls);
        self::assertSame('declared_outcome', $registry->evaluate($definition, $dimension, 'v1',
            new DateTimeImmutable('2042-01-02T00:00:00Z'))['reason']);
        self::assertSame(1, $plugin->calls);
    }

    public function test_scope_substitution_unknown_and_exception_are_held_without_payload_leak(): void
    {
        foreach (['definition' => 'result_scope_mismatch', 'dimension' => 'result_scope_mismatch',
            'time' => 'result_scope_mismatch', 'throw' => 'plugin_failed', 'unknown' => 'unknown_outcome'] as $mode => $reason) {
            $result = $this->registry($this->plugin($mode))->evaluate($this->definition(), $this->dimension(),
                'v1', new DateTimeImmutable('2042-01-01T12:00:00Z'));
            self::assertSame($reason, $result['reason']);
            self::assertNull($result['range']);
            self::assertFalse($result['action_authority']);
            self::assertStringNotContainsString('synthetic internal marker', json_encode($result, JSON_THROW_ON_ERROR));
        }
    }

    public function test_duplicate_mismatched_or_untyped_registrations_are_rejected(): void
    {
        $entry = ['domain' => 'synthetic-efficiency', 'version' => 'v1', 'plugin' => $this->plugin()];
        foreach ([[$entry, $entry], [array_replace($entry, ['domain' => 'different-domain'])],
            [array_replace($entry, ['version' => '../invalid'])], [array_replace($entry, ['plugin' => 'not-a-plugin'])],
            array_fill(0, 65, $entry)] as $registrations) {
            try {
                new DeclaredOpportunityDispatcher($registrations);
                self::fail('Invalid registration accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('opportunity plugin', $exception->getMessage());
            }
        }
    }
}
