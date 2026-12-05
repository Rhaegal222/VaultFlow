<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

/**
 * Explicit in-process composition of reviewed domain plugins.
 * No dynamic loading, external execution, source authentication or sandbox.
 */
final class DeclaredOpportunityDispatcher
{
    /** @var array<string, DomainPlugin> */
    private array $plugins = [];

    /** @param list<array{domain: string, version: string, plugin: DomainPlugin}> $registrations */
    public function __construct(array $registrations)
    {
        if (! array_is_list($registrations) || count($registrations) > 64) {
            throw new InvalidArgumentException('Invalid opportunity plugin registry.');
        }
        foreach ($registrations as $entry) {
            if (! is_array($entry) || count($entry) !== 3
                || ! is_string($entry['domain'] ?? null) || ! self::identifier($entry['domain'])
                || ! is_string($entry['version'] ?? null) || ! self::identifier($entry['version'])
                || ! (($entry['plugin'] ?? null) instanceof DomainPlugin)) {
                throw new InvalidArgumentException('Invalid opportunity plugin registration.');
            }
            $key = $entry['domain'].'/'.$entry['version'];
            if (isset($this->plugins[$key]) || $entry['plugin']->domain() !== $entry['domain']) {
                throw new InvalidArgumentException('Duplicate or mismatched opportunity plugin registration.');
            }
            $this->plugins[$key] = $entry['plugin'];
        }
    }

    /** Dispatch exactly one dimension at an explicit version and instant; no version fallback. */
    public function evaluate(OpportunityDefinition $definition, OutcomeDimension $dimension,
        string $pluginVersion, DateTimeImmutable $asOf): array
    {
        if (! self::identifier($pluginVersion)) {
            throw new InvalidArgumentException('Invalid opportunity plugin version.');
        }
        $estimate = null;
        $reason = 'plugin_unavailable';
        $plugin = $this->plugins[$definition->domain.'/'.$pluginVersion] ?? null;
        if (! $definition->availableAt($asOf)) {
            $reason = 'outside_availability';
        } elseif ($plugin !== null) {
            try {
                $candidate = $plugin->estimate($definition, $dimension, $asOf);
                if ($candidate->definition !== $definition || $candidate->dimension !== $dimension
                    || $candidate->asOf != $asOf) {
                    $reason = 'result_scope_mismatch';
                } else {
                    $estimate = $candidate;
                    $reason = $candidate->central === null ? 'unknown_outcome' : 'declared_outcome';
                }
            } catch (Throwable) {
                // Do not surface plugin exception text, data or stack in the returned contract.
                $reason = 'plugin_failed';
            }
        }
        $range = $estimate === null || $estimate->central === null ? null : [
            'lower' => (string) $estimate->lower,
            'central' => (string) $estimate->central,
            'upper' => (string) $estimate->upper,
        ];
        $input = [
            'domain' => $definition->domain,
            'id' => $definition->id,
            'revision' => $definition->revision,
            'terms_digest' => $definition->termsDigest,
            'baseline_digest' => $definition->baselineDigest,
            'comparison_scope_digest' => $definition->comparisonScopeDigest,
            'observed_at' => self::instant($definition->observedAt),
            'available_until' => self::instant($definition->availableUntil),
            'horizon_start' => self::instant($definition->horizonStart),
            'horizon_end' => self::instant($definition->horizonEnd),
            'evidence_digests' => $definition->evidenceDigests,
            'plugin_version' => $pluginVersion,
            'as_of' => self::instant($asOf),
            'dimension' => [
                'metric' => $dimension->metric, 'unit' => $dimension->unit,
                'currency' => $dimension->currency, 'scale' => $dimension->scale,
                'direction' => $dimension->direction, 'method_version' => $dimension->methodVersion,
                'scenario_digest' => $dimension->scenarioDigest,
            ],
        ];
        $result = [
            'schema' => 'declared_opportunity_dispatch.v1',
            'input' => $input,
            'status' => 'held',
            'reason' => $reason,
            'range' => $range,
            'provenance_verified' => false,
            'qualified' => false,
            'action_authority' => false,
        ];

        return $result + ['result_digest' => hash('sha256', json_encode($result, JSON_THROW_ON_ERROR))];
    }

    private static function identifier(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $value) === 1;
    }

    private static function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }
}
