<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * Internal consumer of a fresh comparison from the locked canonical source.
 * The caller must retain the producer's transaction and locks until commit.
 * Not a request command or independently authenticated evidence proof.
 */
final readonly class AlertIncidentJournal
{
    public function __construct(private MonthlyActualAlertEvaluator $evaluator, private AlertObservationJournal $receipts) {}

    public function recordLocked(User $owner, string $observationId, string $ruleId, int $ruleRevision,
        array $rule, array $evidence, bool $prepareHeld): array
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() < 1
            || ! $db->getPdo()->inTransaction() || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db) {
            throw new LogicException('Alert incident requires the current canonical transaction.');
        }
        $ownerId = $owner->getKey();
        if (! is_int($ownerId) || $ownerId < 1 || ($rule['owner_id'] ?? null) !== $ownerId
            || $ruleRevision < 1 || ! $this->uuid($observationId) || ! $this->uuid($ruleId)) {
            throw new InvalidArgumentException('Invalid scoped incident identity.');
        }
        $comparison = $this->evaluator->evaluate($rule, $evidence);
        // Only a valid, explicit rule reaches here. No raw value is persisted.
        $definition = $this->digest([$rule['metric'], $rule['currency'], $rule['scale'],
            $rule['required_asset_ids'], $rule['operator'], $rule['threshold_minor']]);
        $scope = $this->digest([$definition, $rule['month'], $rule['period']]);

        return $db->transaction(function () use ($db, $owner, $ownerId, $observationId, $ruleId,
            $ruleRevision, $comparison, $definition, $scope, $prepareHeld): array {
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $version = ['user_id' => $ownerId, 'rule_id' => $ruleId, 'rule_revision' => $ruleRevision];
            $row = $db->table('alert_rule_version_keys')->where($version)->first();
            if ($row === null) {
                $db->table('alert_rule_version_keys')->insert($version + ['definition_digest' => $definition]);
            } elseif (! hash_equals($row->definition_digest, $definition)) {
                throw new LogicException('Alert rule version conflicts with recorded definition.');
            }

            $key = ['user_id' => $ownerId, 'observation_id' => $observationId];
            $existing = $db->table('alert_incident_evaluations')->where($key)->first();
            if ($existing !== null) {
                if ($existing->rule_id !== $ruleId || (int) $existing->rule_revision !== $ruleRevision
                    || ! hash_equals($existing->scope_digest, $scope) || $existing->prepare_requested !== $prepareHeld) {
                    throw new LogicException('Alert incident replay conflicts with recorded identity.');
                }
                $receipt = $this->receipts->record($owner, $observationId, $ruleId, $ruleRevision,
                    $comparison, $prepareHeld && $existing->transition === 'opened');
                return $receipt + ['transition' => $existing->transition];
            }
            if ($db->table('alert_observation_receipts')->where($key)->exists()) {
                throw new LogicException('Previously recorded observation is not an incident evaluation.');
            }

            $history = $db->table('alert_incident_evaluations')->where($version)->where('scope_digest', $scope);
            $opened = (clone $history)->where('transition', 'opened')->exists();
            $resolved = (clone $history)->where('transition', 'resolved')->exists();
            $transition = match (true) {
                $comparison['evidence_status'] !== 'known' => 'unqualified',
                $comparison['matches'] === true && $resolved => 'reopen_requires_review',
                $comparison['matches'] === true && $opened => 'still_open',
                $comparison['matches'] === true => 'opened',
                $resolved => 'already_resolved',
                $opened => 'resolved',
                default => 'no_open_incident',
            };
            $receipt = $this->receipts->record($owner, $observationId, $ruleId, $ruleRevision,
                $comparison, $prepareHeld && $transition === 'opened');
            $db->table('alert_incident_evaluations')->insert($key + [
                'rule_id' => $ruleId, 'rule_revision' => $ruleRevision, 'scope_digest' => $scope,
                'transition' => $transition, 'prepare_requested' => $prepareHeld,
            ]);
            return $receipt + ['transition' => $transition];
        });
    }

    private function uuid(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/D', $id) === 1;
    }

    private function digest(array $parts): string
    {
        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }
}
