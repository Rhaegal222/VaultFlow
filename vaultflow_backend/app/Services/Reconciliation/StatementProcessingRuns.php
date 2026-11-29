<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Jobs\ProcessStatementReconciliation;
use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/** Durable historical workflow receipts, not live reconciliation decisions. */
final class StatementProcessingRuns
{
    public const MAX_ATTEMPTS = 3;

    public function submit(User $owner, string $documentId, int $revision, string $assetId, string $operationId): string
    {
        foreach ([$documentId, $assetId, $operationId] as $id) {
            if (! Str::isUuid($id)) {
                $this->fail();
            }
        }
        if ($revision < 1 || $revision > 2147483647) {
            $this->fail();
        }
        $documentId = strtolower($documentId);
        $assetId = strtolower($assetId);
        $operationId = strtolower($operationId);

        return DB::transaction(function () use ($owner, $documentId, $revision, $assetId, $operationId): string {
            FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($documentId)->lockForUpdate()->firstOrFail();
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->lockForUpdate()->firstOrFail();
            $prior = DB::table('statement_processing_runs')->where('user_id', $owner->getKey())->where('operation_id', $operationId)->first();
            if ($prior !== null) {
                if ($prior->financial_document_id !== $documentId || $prior->asset_id !== $assetId || (int) $prior->document_revision !== $revision) {
                    $this->fail();
                }
                if (in_array($prior->status, ['queued', 'running'], true)) {
                    ProcessStatementReconciliation::dispatch($prior->id)->afterCommit();
                }

                return $prior->id;
            }
            $id = (string) Str::uuid();
            DB::table('statement_processing_runs')->insert([
                'id' => $id, 'user_id' => $owner->getKey(), 'financial_document_id' => $documentId,
                'asset_id' => $assetId, 'document_revision' => $revision, 'operation_id' => $operationId,
                'workflow_version' => StatementReconciliationOrchestrator::VERSION, 'status' => 'queued',
                'attempts' => 0, 'created_at' => now(),
            ]);
            ProcessStatementReconciliation::dispatch($id)->afterCommit();

            return $id;
        }, 3);
    }

    public function status(User $owner, string $runId): array
    {
        if (! Str::isUuid($runId)) {
            $this->fail();
        }
        $row = DB::table('statement_processing_runs')->where('user_id', $owner->getKey())->where('id', $runId)->first();
        if ($row === null) {
            throw new ModelNotFoundException();
        }

        return ['id' => $row->id, 'status' => $row->status, 'attempts' => (int) $row->attempts,
            'workflow_version' => $row->workflow_version, 'outcome_code' => $row->outcome_code,
            'finished_at' => $row->finished_at,
            'historical_result' => $row->encrypted_result === null ? null : json_decode(Crypt::decryptString($row->encrypted_result), true, 512, JSON_THROW_ON_ERROR)];
    }

    /** @return bool false means another worker currently holds the claim */
    public function execute(string $runId): bool
    {
        if (! Str::isUuid($runId)) {
            return true;
        }
        $claim = DB::transaction(function () use ($runId): ?object {
            $query = DB::table('statement_processing_runs')->where('id', $runId);
            $row = (clone $query)->lockForUpdate()->first();
            if ($row === null || ! in_array($row->status, ['queued', 'running'], true)) {
                return null;
            }
            if ($row->status === 'running' && (clone $query)->where('lease_until', '>', now())->exists()) {
                return (object) ['busy' => true];
            }
            if ((int) $row->attempts >= self::MAX_ATTEMPTS) {
                $query->update(['status' => 'failed', 'attempt_token' => null, 'lease_until' => null,
                    'outcome_code' => 'attempt_limit', 'finished_at' => now()]);
                return null;
            }
            $row->attempt_token = (string) Str::uuid();
            $row->attempts = (int) $row->attempts + 1;
            $query->update(['status' => 'running', 'attempts' => $row->attempts,
                'attempt_token' => $row->attempt_token, 'lease_until' => now()->addSeconds(75), 'outcome_code' => null]);

            return $row;
        }, 3);
        if ($claim === null) {
            return true;
        }
        if (isset($claim->busy)) {
            return false;
        }
        try {
            if ($claim->workflow_version !== StatementReconciliationOrchestrator::VERSION) {
                $this->finish($claim, 'blocked', 'workflow_version_changed');
                return true;
            }
            $owner = User::query()->findOrFail($claim->user_id);
            $result = (new StatementReconciliationOrchestrator())->run($owner, $claim->financial_document_id,
                (int) $claim->document_revision, $claim->asset_id);
            $encrypted = Crypt::encryptString(json_encode($result, JSON_THROW_ON_ERROR));
            $this->finish($claim, 'succeeded', 'evaluated', $encrypted);
        } catch (ValidationException|ModelNotFoundException) {
            $this->finish($claim, 'blocked', 'evidence_not_current');
        } catch (Throwable) {
            $exhausted = $claim->attempts >= self::MAX_ATTEMPTS;
            $updated = $this->finish($claim, $exhausted ? 'failed' : 'queued', $exhausted ? 'attempt_limit' : 'retryable_error');
            if ($updated && ! $exhausted) {
                // Do not leak original financial payloads or SQL bindings into job logs.
                throw new RuntimeException('Statement reconciliation execution failed; retry required.');
            }
        }

        return true;
    }

    private function finish(object $claim, string $status, string $code, ?string $result = null): bool
    {
        return DB::table('statement_processing_runs')->where('id', $claim->id)
            ->where('status', 'running')->where('attempt_token', $claim->attempt_token)
            ->update(['status' => $status, 'outcome_code' => $code, 'encrypted_result' => $result,
                'attempt_token' => null, 'lease_until' => null, 'finished_at' => $status === 'queued' ? null : now()]) === 1;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['workflow' => 'A consistent owned statement processing command is required.']);
    }
}
