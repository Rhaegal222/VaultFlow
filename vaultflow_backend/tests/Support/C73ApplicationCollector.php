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

    /** Same-install identity checkpoint, only for a quiescent synthetic test fixture.
     * No raw document, extraction payload, corrections or financial amounts returned.
     * Not a cross-install signature, complete content proof or authenticated receipt.
     */
    public function documentIdentityDigest(User $owner): string
    {
        $this->guard();
        $ownerId = $owner->getKey();
        $queries = [
            'documents' => DB::table('financial_documents as d')->where('d.user_id', $ownerId)
                ->orderBy('d.id')->select('d.id', 'd.revision', 'd.status', 'd.validation_status', 'd.type'),
            'extractions' => DB::table('document_extractions as e')
                ->join('financial_documents as d', 'd.id', '=', 'e.financial_document_id')
                ->where('d.user_id', $ownerId)->orderBy('e.id')
                ->select('e.id', 'e.financial_document_id', 'e.revision', 'e.parser_id', 'e.parser_version'),
            'reviews' => DB::table('document_reviews as v')
                ->join('document_extractions as e', 'e.id', '=', 'v.document_extraction_id')
                ->join('financial_documents as d', 'd.id', '=', 'e.financial_document_id')
                ->where('d.user_id', $ownerId)->orderBy('v.id')
                ->select('v.id', 'v.document_extraction_id', 'v.decision'),
            'imports' => DB::table('payslips as p')->where('p.user_id', $ownerId)->orderBy('p.id')
                ->select('p.id', 'p.financial_document_id', 'p.document_extraction_id'),
        ];
        $checkpoint = [];
        foreach ($queries as $name => $query) {
            $rows = $query->limit(1001)->get();
            if ($rows->count() > 1000) {
                throw new RuntimeException('C73 identity checkpoint exceeds synthetic fixture limit.');
            }
            $checkpoint[$name] = $rows->map(static fn (object $row): array => (array) $row)->all();
        }

        return hash('sha256', json_encode($checkpoint, JSON_THROW_ON_ERROR));
    }

    /** The canonical service may acquire locks; this is not a read-only SQL transaction. */
    public function month(User $owner, array $accountIds, string $month): array
    {
        $this->guard();

        return app(FinancialAnalyticsService::class)->actualMonth($owner, $accountIds, $month, 'EUR', 2);
    }
}
