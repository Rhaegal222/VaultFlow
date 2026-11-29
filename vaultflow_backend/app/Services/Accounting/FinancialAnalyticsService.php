<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Reconciliation\StatementCoverageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** BR-11, scoped current-month evidence read model. Not a net-worth or global completeness certificate. */
final class FinancialAnalyticsService
{
    public function __construct(
        private readonly CashFlowClassificationService $flows,
        private readonly AccountingPeriodVerificationService $verification,
    ) {}

    /** @param list<string> $assetIds Explicit required accounts; no implicit account universe. */
    public function actualMonth(User $owner, array $assetIds, string $month, string $currency, int $scale): array
    {
        $range = self::monthRange($month);
        $money = new MinorAmount(0, $currency, $scale);

        return $this->withScope($owner, $assetIds, function (array $ids) use ($owner, $range, $month, $money): array {
            $accounts = [];
            $income = $expense = '0';
            $blockers = [];
            if ($range->end >= gmdate('Y-m-d')) {
                $blockers[] = 'month_not_finished';
            }
            // Legacy evidence is not a second posting source. Even unbound rows can prevent qualification.
            if (DB::table('transactions')->where('user_id', $owner->getKey())
                ->whereBetween('date', [$range->start, $range->end])->exists()) {
                $blockers[] = 'owner_legacy_evidence_present';
            }
            foreach ($ids as $assetId) {
                $flow = $this->flows->forAccount($owner, $assetId, $range);
                $receipt = $this->verification->currentVerification($owner, $assetId, $month);
                $accountBlockers = [];
                if ($receipt === null || $receipt['current_validity'] !== 'current') {
                    $accountBlockers[] = 'current_documentary_attestation_missing';
                } elseif ($receipt['evidence']['currency'] !== $money->currency || $receipt['evidence']['scale'] !== $money->scale) {
                    $accountBlockers[] = 'denomination_mismatch';
                }
                if ($flow['coverage']['resolved_evidence']['status'] !== 'complete'
                    || $flow['coverage']['review_required']['status'] !== 'unobserved') {
                    $accountBlockers[] = 'source_coverage_incomplete';
                }
                $acceptedIncome = $acceptedExpense = '0';
                $observedIncome = $observedExpense = '0';
                $observedCount = 0;
                foreach ($flow['denominations'] as $group) {
                    if ($group['currency'] !== $money->currency || $group['scale'] !== $money->scale) {
                        $accountBlockers[] = 'denomination_mismatch';
                        continue;
                    }
                    foreach ($group['buckets'] as $kind => $bucket) {
                        if ($kind === 'accepted_manual_cash_income') {
                            $observedIncome = bcadd($observedIncome, $bucket['credits_minor'], 0);
                            $observedCount += $bucket['count'];
                            $accountBlockers[] = 'manual_economic_evidence_not_verified';
                        } elseif ($kind === 'accepted_manual_cash_expense') {
                            $observedExpense = bcadd($observedExpense, $bucket['debits_minor'], 0);
                            $observedCount += $bucket['count'];
                            $accountBlockers[] = 'manual_economic_evidence_not_verified';
                        } elseif ($kind === 'accepted_documentary_salary_income') {
                            $acceptedIncome = bcadd($acceptedIncome, $bucket['credits_minor'], 0);
                            $observedIncome = bcadd($observedIncome, $bucket['credits_minor'], 0);
                            $observedCount += $bucket['count'];
                        } elseif ($kind === 'accepted_documentary_cash_expense') {
                            $acceptedExpense = bcadd($acceptedExpense, $bucket['debits_minor'], 0);
                            $observedExpense = bcadd($observedExpense, $bucket['debits_minor'], 0);
                            $observedCount += $bucket['count'];
                        } elseif ($kind === 'accepted_documentary_refund') {
                            $acceptedExpense = bcsub($acceptedExpense, $bucket['credits_minor'], 0);
                            $observedExpense = bcsub($observedExpense, $bucket['credits_minor'], 0);
                            $observedCount += $bucket['count'];
                        } elseif ($kind !== 'confirmed_internal_transfer') {
                            // Fail closed on any unknown future bucket, corrections, pending refunds or manual transfer.
                            $accountBlockers[] = 'unqualified_economic_bucket:'.$kind;
                        }
                    }
                }
                $accountBlockers = array_values(array_unique($accountBlockers));
                $coverage = $flow['coverage'];
                // Only an exact, currently revalidated monthly attestation proves posted coverage.
                // This is distinct from economic qualification and never fills an unobserved month.
                if ($receipt !== null && $receipt['current_validity'] === 'current'
                    && $receipt['evidence']['currency'] === $money->currency && $receipt['evidence']['scale'] === $money->scale) {
                    $coverage['posted'] = (new StatementCoverageService())->calculate($range, [$range]);
                }
                $accounts[] = [
                    'asset_id' => $assetId, 'coverage' => $coverage,
                    'attestation_id' => $receipt['id'] ?? null,
                    'attestation_digest' => $receipt['evidence_digest'] ?? null,
                    'attestation_current' => $receipt['current_validity'] ?? 'unknown',
                    'observed_accepted_subtotal' => $observedCount === 0 ? null : [
                        'income_minor' => $observedIncome, 'expense_minor' => $observedExpense,
                    ],
                    'blockers' => $accountBlockers,
                ];
                foreach ($accountBlockers as $reason) {
                    $blockers[] = $assetId.':'.$reason;
                }
                $income = bcadd($income, $acceptedIncome, 0);
                $expense = bcadd($expense, $acceptedExpense, 0);
            }
            $qualified = $blockers === [];
            $actual = null;
            if ($qualified) {
                $saving = bcsub($income, $expense, 0);
                $actual = ['income_minor' => $income, 'net_expense_minor' => $expense, 'savings_minor' => $saving,
                    'savings_rate_percent' => self::ratio($saving, $income)];
            }

            return [
                'contract_version' => 1, 'basis' => 'current_scoped_month', 'month' => $month,
                'period' => ['start' => $range->start, 'end' => $range->end],
                'currency' => $money->currency, 'scale' => $money->scale, 'required_asset_ids' => $ids,
                'scope_is_owner_wide' => false, 'accounts' => $accounts, 'qualified' => $qualified,
                'actual' => $actual, 'blockers' => $blockers, 'net_worth' => null,
                'posting_authority' => false, 'observed_at' => now()->toIso8601String(),
            ];
        });
    }

    /** Exact percentage as a rational; undefined for zero or negative income. */
    public static function ratio(string $saving, string $income): ?array
    {
        return bccomp($income, '0', 0) > 0
            ? ['numerator' => bcmul($saving, '100', 0), 'denominator' => $income] : null;
    }

    public static function monthRange(string $month): DateRange
    {
        if (! preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month) || str_starts_with($month, '0000')) {
            throw ValidationException::withMessages(['month' => 'Invalid calendar month.']);
        }
        $start = $month.'-01';

        return new DateRange($start, DateRange::date($start)->modify('last day of this month')->format('Y-m-d'));
    }

    /** Hold the same document/owner scope for all accounts and months of a single read. */
    public function withScope(User $owner, array $assetIds, callable $read): mixed
    {
        if (! array_is_list($assetIds) || $assetIds === [] || count($assetIds) > 50) {
            throw ValidationException::withMessages(['accounts' => 'Unique explicit account scope required.']);
        }
        foreach ($assetIds as $id) {
            if (! is_string($id) || ! Str::isUuid($id) || strtolower($id) !== $id) {
                throw ValidationException::withMessages(['accounts' => 'Invalid account identity.']);
            }
        }
        if (count(array_unique($assetIds, SORT_STRING)) !== count($assetIds)) {
            throw ValidationException::withMessages(['accounts' => 'Unique explicit account scope required.']);
        }
        sort($assetIds, SORT_STRING);

        return DB::transaction(function () use ($owner, $assetIds, $read): mixed {
            $ownerId = (int) $owner->getKey();
            $bank = DB::table('statement_imports')->where('user_id', $ownerId)->select('financial_document_id');
        $payroll = DB::table('salary_payroll_links')->where('user_id', $ownerId)->select('financial_document_id');
        $scope = DB::query()->fromSub($bank->union($payroll), 'sources')->orderBy('financial_document_id');
            $docs = (clone $scope)->limit(10001)->pluck('financial_document_id')->all();
            if (count($docs) > 10000) {
                throw ValidationException::withMessages(['accounts' => 'Evidence scope exceeds supported limit.']);
            }
            $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $docs)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if ($docs !== $locked || $docs !== (clone $scope)->limit(10001)->pluck('financial_document_id')->all()) {
                throw ValidationException::withMessages(['accounts' => 'Evidence scope changed.']);
            }
            $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $assetIds)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if ($owned !== $assetIds) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
            }

            return $read($assetIds);
        }, 3);
    }
}
