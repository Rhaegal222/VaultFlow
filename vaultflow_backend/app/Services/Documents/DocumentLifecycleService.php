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
     * Internal processing transitions only. Review decisions must go through
     * the future review service, with validated evidence and a revision lock.
     */
    public function transition(User $owner, string $id, DocumentStatus $expected, DocumentStatus $next): FinancialDocument
    {
        if (! $expected->permits($next) || $next === DocumentStatus::Validated) {
            throw ValidationException::withMessages(['status' => 'Invalid processing transition.']);
        }

        return DB::transaction(function () use ($owner, $id, $expected, $next) {
            $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
            $document = (clone $query)->firstOrFail();

            // Compare-and-swap also protects concurrent writers on SQLite.
            $changed = (clone $query)->where('status', $expected->value)->update([
                'status' => $next->value,
                'validation_status' => $next === DocumentStatus::Rejected ? 'rejected' : 'unvalidated',
                'updated_at' => now(),
            ]);

            if ($changed !== 1) {
                throw ValidationException::withMessages(['status' => 'Document state changed.']);
            }

            DB::table('document_state_events')->insert([
                'financial_document_id' => $document->getKey(),
                'from_status' => $expected->value,
                'to_status' => $next->value,
                'created_at' => now(),
            ]);

            return $document->refresh();
        });
    }
}
