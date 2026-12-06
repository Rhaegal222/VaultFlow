<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\BudgetPlanItem;
use App\Data\Accounting\RationalMinorAmount;
use App\Data\Accounting\RecurrenceInput;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** BR-06: explicit whole-scope expense plan, not category-level actual authority. */
final class BudgetService
{
    public function __construct(
        private readonly FinancialAnalyticsService $analytics,
        private readonly RecurrenceNormalizer $normalizer,
    ) {}

    /** @param list<BudgetPlanItem> $items Full replacement of declared plan contents in a new effective month. */
    public function append(User $owner, string $planId, int $expectedVersion, string $effectiveMonth,
        array $assetIds, string $currency, int $scale, array $items, string $operationKey): array
    {
        $month = FinancialAnalyticsService::monthRange($effectiveMonth)->start;
        $denomination = new MinorAmount(0, $currency, $scale);
        if (! $this->uuid($planId) || $expectedVersion < 0 || $expectedVersion >= 2147483647
            || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || ! array_is_list($items) || count($items) > 1000) {
            $this->fail('Invalid budget plan command.');
        }
        $entries = [];
        foreach ($items as $item) {
            if (! $item instanceof BudgetPlanItem || ! $this->uuid($item->obligationId)
                || ! $this->uuid($item->groupId) || isset($entries[$item->obligationId])
                || $item->amount->minor < 0 || ! $denomination->compatibleWith($item->amount)) {
                $this->fail('Invalid or duplicate budget obligation.');
            }
            $entries[$item->obligationId] = ['obligation_id' => $item->obligationId, 'group_id' => $item->groupId,
                'minor' => (string) $item->amount->minor, 'frequency' => $item->frequency->value];
        }
        ksort($entries, SORT_STRING);

        return $this->analytics->withScope($owner, $assetIds, function (array $ids) use ($owner, $planId,
            $expectedVersion, $month, $currency, $scale, $entries, $operationKey): array {
            $ownerId = (int) $owner->getKey();
            $payload = ['schema' => 1, 'user_id' => $ownerId, 'plan_id' => $planId, 'version' => $expectedVersion + 1,
                'effective_month' => $month, 'asset_ids' => $ids, 'currency' => $currency, 'scale' => $scale,
                'items' => array_values($entries), 'operation_key' => $operationKey];
            $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
            $digest = hash('sha256', $encoded);
            $prior = DB::table('budget_plan_versions')->where('user_id', $ownerId)->where('operation_key', $operationKey)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail('Budget operation key conflicts.');
                }
                $this->payload($prior);

                return $this->receipt($prior, true);
            }
            $latest = DB::table('budget_plan_versions')->where('user_id', $ownerId)->where('plan_id', $planId)
                ->orderByDesc('version')->first();
            if ((int) ($latest?->version ?? 0) !== $expectedVersion
                || ($latest !== null && $month <= $latest->effective_month)) {
                $this->fail('Budget version or effective month conflicts.');
            }
            if ($latest !== null) {
                $previous = $this->payload($latest);
                if ($previous['asset_ids'] !== $ids || $previous['currency'] !== $currency || $previous['scale'] !== $scale) {
                    $this->fail('A new scope or denomination requires a separate plan.');
                }
            }
            $id = (string) Str::uuid();
            DB::table('budget_plan_versions')->insert([
                'id' => $id, 'user_id' => $ownerId, 'plan_id' => $planId, 'version' => $expectedVersion + 1,
                'effective_month' => $month, 'operation_key' => $operationKey, 'payload_digest' => $digest,
                'encrypted_payload' => Crypt::encryptString($encoded),
            ]);

            return $this->receipt(DB::table('budget_plan_versions')->where('id', $id)->first(), false);
        });
    }

    /** Current comparison against the version effective in the requested month, not historical as-known replay. */
    public function compare(User $owner, string $planId, array $assetIds, string $month): ?array
    {
        $range = FinancialAnalyticsService::monthRange($month);
        if (! $this->uuid($planId)) {
            $this->fail('Invalid budget plan identity.');
        }

        return $this->analytics->withScope($owner, $assetIds, function (array $ids) use ($owner, $planId, $month, $range): ?array {
            $stream = DB::table('budget_plan_versions')->where('user_id', $owner->getKey())->where('plan_id', $planId);
            $latest = (clone $stream)->orderByDesc('version')->first();
            if ($latest === null) {
                throw new ModelNotFoundException();
            }
            $currentScope = $this->payload($latest);
            if ($currentScope['asset_ids'] !== $ids) {
                $this->fail('Budget requires its exact declared account scope.');
            }
            $row = $stream->where('effective_month', '<=', $range->start)->orderByDesc('version')->first();
            if ($row === null) {
                return null; // No declared plan, not an empty or zero plan.
            }
            $payload = $this->payload($row);
            $currency = $payload['currency'];
            $scale = $payload['scale'];
            if ($payload['asset_ids'] !== $ids || $currency !== $currentScope['currency'] || $scale !== $currentScope['scale']) {
                $this->fail('Budget plan scope requires review.');
            }
            $items = $groups = [];
            foreach ($payload['items'] as $entry) {
                $input = new RecurrenceInput(new MinorAmount((int) $entry['minor'], $currency, $scale),
                    RecurrenceFrequency::from($entry['frequency']));
                $items[] = $input;
                $groups[$entry['group_id']][] = $input;
            }
            ksort($groups, SORT_STRING);
            $planned = $this->normalizer->aggregate($items, $currency, $scale)['monthly'];
            $plannedGroups = [];
            foreach ($groups as $group => $inputs) {
                $plannedGroups[] = ['group_id' => $group,
                    'planned_monthly_minor' => $this->ratio($this->normalizer->aggregate($inputs, $currency, $scale)['monthly']),
                    'actual_minor' => null, 'variance_minor' => null];
            }
            $actual = $this->analytics->actualMonth($owner, $ids, $month, $currency, $scale);
            $expense = $actual['actual']['net_expense_minor'] ?? null;
            $scaledActual = $expense === null ? null : bcmul($expense, (string) $planned->denominator, 0);
            $variance = $scaledActual === null ? null : ['numerator' => bcsub($scaledActual, $planned->numerator, 0),
                'denominator' => (string) $planned->denominator];

            return ['contract' => 'p3_budget_comparison', 'contract_version' => 1, 'plan' => $this->receipt($row, false),
                'month' => $month, 'currency' => $currency, 'scale' => $scale, 'required_asset_ids' => $ids,
                'basis' => 'declared_whole_scope_normalized_expense_plan', 'scope_is_owner_wide' => false,
                'planned_monthly_minor' => $this->ratio($planned), 'planned_groups' => $plannedGroups,
                'actual_net_expense_minor' => $expense, 'variance_minor' => $variance,
                'utilization_percent' => $scaledActual === null || bccomp($planned->numerator, '0', 0) <= 0 ? null
                    : ['numerator' => bcmul($scaledActual, '100', 0), 'denominator' => $planned->numerator],
                'actual_qualified' => $actual['qualified'], 'accounts' => $actual['accounts'], 'blockers' => $actual['blockers'],
                'category_actuals_supported' => false, 'posting_authority' => false];
        });
    }

    private function payload(object $row): array
    {
        $encoded = Crypt::decryptString($row->encrypted_payload);
        if (! hash_equals($row->payload_digest, hash('sha256', $encoded))) {
            $this->fail('Budget payload requires review.');
        }
        $data = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);
        if ($data['schema'] !== 1 || $data['user_id'] !== (int) $row->user_id || $data['plan_id'] !== $row->plan_id
            || $data['version'] !== (int) $row->version || $data['effective_month'] !== $row->effective_month
            || $data['operation_key'] !== $row->operation_key) {
            $this->fail('Budget payload binding requires review.');
        }

        return $data;
    }

    private function receipt(object $row, bool $replayed): array
    {
        return ['id' => $row->id, 'plan_id' => $row->plan_id, 'version' => (int) $row->version,
            'effective_month' => substr($row->effective_month, 0, 7), 'payload_digest' => $row->payload_digest,
            'recorded_at' => $row->recorded_at, 'replayed' => $replayed, 'posting_authority' => false];
    }

    private function ratio(RationalMinorAmount $amount): array
    {
        return ['numerator' => $amount->numerator, 'denominator' => (string) $amount->denominator];
    }

    private function uuid(string $id): bool
    {
        return Str::isUuid($id) && strtolower($id) === $id;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['budget' => $message]);
    }
}
