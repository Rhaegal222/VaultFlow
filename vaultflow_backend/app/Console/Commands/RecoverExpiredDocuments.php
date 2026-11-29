<?php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentRecoveryService;
use Illuminate\Console\Command;

final class RecoverExpiredDocuments extends Command
{
    protected $signature = 'documents:recover-expired';
    protected $description = 'Expire abandoned document processing attempts without replay';

    public function handle(DocumentRecoveryService $recovery): int
    {
        $count = 0;
        // Bound work per invocation; the scheduled next run drains the remainder.
        $rows = FinancialDocument::query()->where('status', 'processing')
            ->where('processing_started_at', '<=', now()->subMinutes(30))
            ->orderBy('processing_started_at')->orderBy('id')
            ->limit(100)->get(['id', 'user_id', 'revision']);
        foreach ($rows as $row) {
            $owner = User::query()->find($row->user_id);
            if ($owner !== null && $recovery->expire($owner, $row->id, (int) $row->revision)) {
                $count++;
            }
        }
        $this->info('Expired attempts: '.$count);
        return self::SUCCESS;
    }
}
