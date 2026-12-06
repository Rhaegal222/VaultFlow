<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Payslips\ReviewedPayslipImportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class PayslipImportObservationConcurrencyTest extends TestCase
{
    public function test_independent_observer_never_reports_uncommitted_or_rolled_back_import(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p5_payroll_race_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.p5_payroll_test' => array_replace(
                config('database.connections.pgsql'), ['search_path' => $schema])]);
            DB::setDefaultConnection('p5_payroll_test');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            foreach ([
                '0001_01_01_000000_create_users_table.php',
                '2026_09_23_100000_create_payslips_table.php',
                '2026_11_29_190000_create_financial_documents_table.php',
                '2026_11_29_190200_create_document_extractions_table.php',
                '2026_11_29_190500_link_payslips_to_reviewed_documents.php',
            ] as $file) {
                (require database_path('migrations/'.$file))->up();
            }

            $foreign = $this->owner('foreign');
            foreach (['commit', 'rollback'] as $outcome) {
                $owner = $this->owner($outcome);
                [$document, $extraction] = $this->reviewed($owner);
                $this->assertObservation($this->read($schema, $owner, $document), $document, null, null);
                DB::beginTransaction();
                try {
                    // The real producer returns from a nested transaction while the
                    // outer transaction still owns the uncommitted payroll row.
                    $payroll = app(ReviewedPayslipImportService::class)->import($owner, $document, 1);
                    self::assertSame(1, DB::transactionLevel());
                    self::assertSame(1, DB::table('payslips')->where('financial_document_id', $document)->count());
                    self::assertSame($extraction, $payroll->document_extraction_id);
                    // Worker completes before the outer transaction releases:
                    // a separate read-only PG connection sees no dirty row.
                    $this->assertObservation($this->read($schema, $owner, $document), $document, null, null);
                    $other = $this->read($schema, $foreign, $document);
                    self::assertNull($other['exact']);
                    self::assertNull($other['different']);
                    if ($outcome === 'commit') {
                        DB::commit();
                    } else {
                        DB::rollBack();
                    }
                } finally {
                    if (DB::transactionLevel() > 0) {
                        DB::rollBack();
                    }
                }
                $expected = $outcome === 'commit' ? $payroll->getKey() : null;
                $this->assertObservation($this->read($schema, $owner, $document), $document, $expected,
                    $expected === null ? null : $extraction);
                self::assertSame($expected === null ? 0 : 1,
                    DB::table('payslips')->where('financial_document_id', $document)->count());
                $other = $this->read($schema, $foreign, $document);
                self::assertNull($other['exact']);
                self::assertNull($other['different']);
            }
            self::assertSame(1, DB::table('payslips')->count());
        } finally {
            DB::setDefaultConnection('pgsql');
            DB::purge('p5_payroll_test');
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function owner(string $label): User
    {
        return User::create(['name' => 'Synthetic '.$label, 'email' => $label.'@example.test',
            'password' => 'synthetic-only']);
    }

    private function reviewed(User $owner): array
    {
        $document = new FinancialDocument();
        $document->forceFill(['user_id' => $owner->id, 'content_hash' => hash('sha256', (string) Str::uuid()),
            'size_bytes' => 1, 'mime_type' => 'text/plain', 'source' => 'upload',
            'encrypted_content' => 'synthetic', 'type' => 'payslip', 'status' => 'validated',
            'validation_status' => 'validated', 'revision' => 1])->save();
        $extraction = DocumentExtraction::create(['financial_document_id' => $document->id,
            'revision' => 1, 'parser_id' => 'payslip_it_labelled', 'parser_version' => 'synthetic',
            'payload' => ['type' => 'payslip', 'fields' => ['period' => '2041-07',
                'employer' => 'Synthetic Fixture', 'payment_kind' => 'regular',
                'gross_minor' => 2100, 'net_minor' => 1800], 'warnings' => []],
            'created_at' => now()]);
        DocumentReview::create(['document_extraction_id' => $extraction->id,
            'decision' => 'confirm', 'corrections' => [], 'created_at' => now()]);
        return [$document->id, $extraction->id];
    }

    private function read(string $schema, User $owner, string $document): array
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_payslip_observer.php'),
            $schema, (string) $owner->id, $document], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
            'DB_PORT' => (string) config('database.connections.pgsql.port'),
            'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
            'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
        ]);
        $worker->setTimeout(15);
        try {
            $worker->run();
            self::assertTrue($worker->isSuccessful(), 'Independent read-only payroll observer failed.');
            self::assertSame('', $worker->getErrorOutput());
            $result = json_decode($worker->getOutput(), true, 8, JSON_THROW_ON_ERROR);
            self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $result['pid']);
            return $result;
        } finally {
            $worker->stop(1);
        }
    }

    private function assertObservation(array $result, string $document, ?string $payroll, ?string $extraction): void
    {
        foreach ([1 => [$payroll, $extraction], 2 => [null, null]] as $revision => [$id, $evidence]) {
            self::assertSame([
                'contract' => 'payslip_import_observation_v1',
                'financial_document_id' => $document,
                'revision' => $revision,
                'import_status' => $id === null ? 'not_observed' : 'observed_imported',
                'payslip_id' => $id,
                'document_extraction_id' => $evidence,
                'posting_authority' => false,
                'retry_authority' => false,
            ], $result[$revision === 1 ? 'exact' : 'different']);
        }
    }
}
