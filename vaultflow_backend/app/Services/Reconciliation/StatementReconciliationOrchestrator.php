<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Enums\ReconciliationStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Current evidence workflow; no automated confirmation or posting. */
final class StatementReconciliationOrchestrator
{
    public const VERSION = '1';

    public function run(User $owner, string $documentId, int $revision, string $assetId): array
    {
        // Durable idempotent import first. If the read phase fails, rerun safely.
        $receipt = (new StatementImportApplication())->import($owner, $documentId, $revision, $assetId);
        $projection = (new CanonicalStatementMovements())->forOwner($owner);
        $configuration = (new TransferWindowRegistry())->current($owner);
        $batch = $projection['imports'][$receipt->id] ?? null;
        $result = [
            'workflow_version' => self::VERSION, 'transfer_policy_version' => TransferMatchingPolicy::VERSION,
            'transfer_window' => $configuration,
            'import_id' => $receipt->id, 'import_replayed' => $receipt->replayed,
            'status' => 'requires_review', 'basis' => 'current_evidence_proposals',
            'unresolved_import_ids' => $projection['unresolved_import_ids'],
            'coverage' => null, 'balance_observation_ids' => [], 'transfer_proposals' => [],
            'posting_authority' => false,
        ];
        if ($batch === null) {
            $result['blocker'] = 'source_no_longer_current';

            return $result;
        }
        $range = new DateRange($batch['period_start'], $batch['period_end']);
        $result['coverage'] = (new CurrentStatementCoverage())->fromProjection($projection, $batch['asset_id'], $range);
        $balances = (new ReviewedStatementBalances())->currentCandidates($owner, $batch['asset_id'], $range->end);
        $result['balance_observation_ids'] = array_values(array_column(array_filter($balances,
            fn (array $candidate): bool => $candidate['statement_import_id'] === $receipt->id), 'id'));

        if ($projection['unresolved_import_ids'] !== []) {
            $result['blocker'] = 'unresolved_overlap';

            return $result;
        }

        $ownerId = (int) $owner->getKey();
        $legs = (new CanonicalTransferLegs())->fromProjection($ownerId, $projection);
        $decisions = (new TransferMatchingPolicy($configuration['window_days']))->evaluate($ownerId, array_values($legs));
        $ids = array_keys($legs);
        // Advisory reservation information; the write service always rechecks.
        $reserved = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $pairs = DB::table('staged_transfer_reconciliations')->where('user_id', $ownerId)
                ->where(fn ($query) => $query->whereIn('outflow_row_id', $chunk)->orWhereIn('inflow_row_id', $chunk))
                ->get(['outflow_row_id', 'inflow_row_id']);
            foreach ($pairs as $pair) {
                $reserved[$pair->outflow_row_id] = $reserved[$pair->inflow_row_id] = true;
            }
            $salary = DB::table('salary_receipt_active as a')->join('salary_receipt_decisions as d', 'd.id', '=', 'a.decision_id')
                ->where('d.user_id', $ownerId)->whereIn('a.movement_id', $chunk)->pluck('a.movement_id');
            foreach ($salary as $id) {
                $reserved[$id] = true;
            }
        }
        foreach ($legs as $id => $leg) {
            $decision = $decisions[$id];
            $row = $projection['movements'][$id];
            // Limit the returned proposals to the requested account and interval;
            // matching itself used the entire owner scope.
            if ($leg->accountId !== $batch['asset_id'] || $leg->bookedOn < $range->start || $leg->bookedOn > $range->end) {
                continue;
            }
            $blocked = isset($reserved[$id]) || ($decision->matchedId !== null && isset($reserved[$decision->matchedId]));
            $status = $decision->status === ReconciliationStatus::Reconciled ? 'exact_candidate' : $decision->status->value;
            $result['transfer_proposals'][] = [
                'movement_id' => $id, 'source_ids' => $row['source_ids'],
                'status' => $blocked ? 'requires_review' : $status,
                'reserved_or_historical' => $blocked, 'candidate_ids' => $decision->candidateIds,
                'matched_candidate_id' => $blocked ? null : $decision->matchedId,
                'residual_minor' => $decision->residualMinor,
            ];
        }
        $result['status'] = 'evaluated';

        return $result;
    }
}
