<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DocumentRecoveryService
{
    /** Expire a stale processing attempt. No automatic replay or financial posting. */
    public function expire(User $owner, string $id, int $revision): bool
    {
        return DB::transaction(function () use ($owner, $id, $revision) {
            $changed = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id)
                ->where('revision', $revision)->where('status', 'processing')
                ->where('processing_started_at', '<=', now()->subMinutes(30))
                ->update(['status' => 'failed', 'processing_error' => 'processing_expired',
                    'processing_started_at' => null, 'updated_at' => now()]);
            if ($changed !== 1) {
                return false;
            }
            DB::table('document_state_events')->insert(['financial_document_id' => $id,
                'from_status' => 'processing', 'to_status' => 'failed', 'created_at' => now()]);
            return true;
        });
    }
}
