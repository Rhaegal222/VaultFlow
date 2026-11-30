<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use App\Services\Accounting\FinancialAnalyticsService;
use App\Services\Accounting\LedgerJournal;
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

    /** Quiescent same-install test checkpoint, not a transactionally atomic or
     * cross-install provenance proof. Do not publish the returned digest.
     */
    public function ledgerCheckpoint(User $owner): array
    {
        $this->guard();
        $ownerId = $owner->getKey();
        $queries = [
            'accounts' => DB::table('ledger_accounts')->where('user_id', $ownerId)
                ->orderBy('asset_id')->select('asset_id', 'currency', 'currency_scale'),
            'postings' => DB::table('ledger_postings')->where('user_id', $ownerId)->orderBy('id')
                ->select('id', 'operation_key', 'payload_digest', 'recorded_at', 'kind', 'asset_id', 'counter_asset_id', 'currency', 'currency_scale',
                    'delta_minor', 'counter_delta_minor', 'booked_on', 'counter_booked_on',
                    'effective_on', 'counter_effective_on', 'provenance', 'contract_version',
                    'reconciliation_id', 'canonical_movement_id', 'source_kind', 'reversal_of',
                    'correction_basis', 'correction_source_id', 'correction_reversal_id', 'correction_document_revision'),
            'entries' => DB::table('ledger_entries')->where('user_id', $ownerId)
                ->orderBy('posting_id')->orderBy('leg')
                ->select('posting_id', 'leg', 'asset_id', 'currency', 'currency_scale', 'delta_minor',
                    'booked_on', 'effective_on', 'kind'),
            'sources' => DB::table('ledger_posting_sources')->where('user_id', $ownerId)
                ->orderBy('source_row_id')->select('source_row_id', 'posting_id', 'canonical_row_id', 'extraction_id'),
        ];
        $checkpoint = [];
        foreach ($queries as $name => $query) {
            $rows = $query->limit(1001)->get();
            if ($rows->count() > 1000) {
                throw new RuntimeException('C73 ledger checkpoint exceeds synthetic fixture limit.');
            }
            $checkpoint[$name] = $rows->map(static fn (object $row): array => (array) $row)->all();
        }

        return [
            'counts' => array_map('count', $checkpoint),
            'digest' => hash('sha256', json_encode($checkpoint, JSON_THROW_ON_ERROR)),
        ];
    }

    /** Null is missing opening evidence, never a zero balance. */
    public function canonicalBalance(User $owner, string $assetId, string $bookedThrough): ?string
    {
        $this->guard();
        $amount = app(LedgerJournal::class)->balance($owner, $assetId, $bookedThrough);
        if ($amount === null) {
            return null;
        }
        if ($amount->currency !== 'EUR' || $amount->scale !== 2) {
            throw new RuntimeException('C73 ledger denomination mismatch.');
        }

        return (string) $amount->minor;
    }

    public function canonicalTransit(User $owner, string $bookedThrough): string
    {
        $this->guard();
        $amount = app(LedgerJournal::class)->cashInTransit($owner, $bookedThrough, 'EUR', 2);
        if ($amount->currency !== 'EUR' || $amount->scale !== 2) {
            throw new RuntimeException('C73 ledger denomination mismatch.');
        }

        return (string) $amount->minor;
    }

    /** The canonical service may acquire locks; this is not a read-only SQL transaction. */
    public function month(User $owner, array $accountIds, string $month): array
    {
        $this->guard();

        return app(FinancialAnalyticsService::class)->actualMonth($owner, $accountIds, $month, 'EUR', 2);
    }
}
