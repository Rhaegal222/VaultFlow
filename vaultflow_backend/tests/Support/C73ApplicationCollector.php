<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use App\Services\Accounting\FinancialAnalyticsService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Test-only C73 collector: no expected data, writes, or production entrypoint. */
final class C73ApplicationCollector
{
    private function guard(): void
    {
        if (! app()->environment('testing') || config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.database') !== 'vaultflow_test'
            || ! empty(config('database.connections.pgsql.url'))
            || DB::selectOne('SELECT current_database() AS name')->name !== 'vaultflow_test'
            || (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version < 170000
            || (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version >= 180000) {
            throw new RuntimeException('C73 collector requires isolated PostgreSQL 17 test storage.');
        }
    }

    /** Global counts are meaningful only in the dedicated isolated test fixture. */
    public function counts(): array
    {
        $this->guard();

        return [
            'documents' => DB::table('financial_documents')->count(),
            'postings' => DB::table('ledger_postings')->count(),
            'jobs' => DB::table('jobs')->count(),
            'imported_payslips' => DB::table('payslips')->count(),
            'legacy_transactions' => DB::table('transactions')->count(),
            'extractions' => DB::table('document_extractions')->count(),
            'reviews' => DB::table('document_reviews')->count(),
        ];
    }

    /** The canonical service may acquire locks; this is not a read-only SQL transaction. */
    public function month(User $owner, array $accountIds, string $month): array
    {
        $this->guard();

        return app(FinancialAnalyticsService::class)->actualMonth($owner, $accountIds, $month, 'EUR', 2);
    }
}
