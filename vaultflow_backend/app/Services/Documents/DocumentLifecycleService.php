<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentStatus;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DocumentLifecycleService
{
    /**
     * Generic transition is restricted to initial queueing. Processing, classification,
     * recovery and review own their transactional state changes.
     */
    public function transition(User $owner, string $id, DocumentStatus $expected, DocumentStatus $next): FinancialDocument
    {
        if ($expected !== DocumentStatus::Received || $next !== DocumentStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'Invalid processing transition.']);
        }

        return DB::transaction(function () use ($owner, $id, $expected, $next) {
            $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
            $document = (clone $query)->firstOrFail();

            // Compare-and-swap protects concurrent writers on PostgreSQL.
            $changed = (clone $query)->where('revision', $document->revision)->where('status', $expected->value)->update([
                'status' => $next->value,
                'validation_status' => $next === DocumentStatus::Rejected ? 'rejected' : 'unvalidated',
                'processing_started_at' => $next === DocumentStatus::Processing ? now() : null,
                'processing_error' => $next === DocumentStatus::Failed ? 'processing_failed' : null,
                'updated_at' => now(),
            ]);

            if ($changed !== 1) {
                throw ValidationException::withMessages(['status' => 'Document state changed.']);
            }

            self::record($document->getKey(), $expected, $next);

            return $document->refresh();
        });
    }
    /** Internal audit writer. Call only in the same transaction as the state update. */
    public static function record(string $id, DocumentStatus $from, DocumentStatus $to): void
    {
        if (! $from->permits($to)) {
            throw ValidationException::withMessages(['status' => 'Invalid document transition.']);
        }
        DB::table('document_state_events')->insert(['financial_document_id' => $id,
            'from_status' => $from->value, 'to_status' => $to->value, 'created_at' => now()]);
    }
}
