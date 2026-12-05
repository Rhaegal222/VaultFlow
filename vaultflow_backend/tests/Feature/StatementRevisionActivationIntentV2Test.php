<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementRevisionDependencies;
use App\Services\Reconciliation\StatementRevisionActivationIntent;
use App\Services\Reconciliation\StatementRevisionActivationIntentV2;
use App\Services\Reconciliation\StatementRevisionActivationProofV2;
use App\Services\Reconciliation\StatementRevisionActivationValidatorV2;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Producer persistence tests with an explicitly synthetic P3 test double. */
final class StatementRevisionActivationIntentV2Test extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic V2 account', 'type' => 'LIQUIDITY']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/08/2042 - 31/08/2042\nValuta: EUR\nSaldo iniziale: 8,71\nSaldo finale: 6,34\nTotale entrate: 0,00\nTotale uscite: 2,37\n09/08/2042|09/08/2042|Synthetic movement|2,37|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('intent-v2.txt', $text));
        $imports = app(StatementImportApplication::class);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $previous = $imports->import($owner, $doc->id, 1, $asset->id);
        DB::table('financial_documents')->where('id', $doc->id)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 2, 'confirm');
        $current = $imports->import($owner, $doc->id, 2, $asset->id);
        $old = DB::table('statement_import_rows')->where('statement_import_id', $previous->id)->value('id');
        $new = DB::table('statement_import_rows')->where('statement_import_id', $current->id)->value('id');
        $review = app(StatementRevisionReview::class);
        $review->record($owner, $current->id, $previous->id, [$new => null], [$old], 'Synthetic unresolved difference');
        $scope = $review->consumptionScope($owner, $current->id);
        self::assertNotNull($scope);
        $state = str_repeat('a', 64); // synthetic test-double pin, not a P3 state oracle
        $proof = StatementRevisionActivationProofV2::digest((int) $owner->id, $asset->id, $current->id,
            $scope['current_extraction_id'], 2, $scope['review_id'], $scope['graph_fingerprint'], $scope['scope_digest'], $state, []);
        $rows = [
            ['row_id' => $new, 'code' => 'new_event', 'reason' => 'Synthetic proposed event', 'proof' => null],
            ['row_id' => $old, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic proposed retirement', 'proof' => null],
        ];
        $v2 = [$owner, (string) Str::uuid(), $current->id, $scope['current_extraction_id'], $scope['review_id'], 2,
            $scope['graph_fingerprint'], $state, $proof, $rows];
        $v1 = array_slice($v2, 0, 8);
        $v1[] = array_map(fn (array $row) => array_diff_key($row, ['proof' => true]), $rows);
        return [$v2, $v1, $doc->id, $scope];
    }

    private function bindSyntheticValidator(array $scope, array $facts = []): object
    {
        $double = new class($scope, $facts) implements StatementRevisionActivationValidatorV2 {
            public int $calls = 0;
            public function __construct(private array $scope, private array $facts) {}
            public function validateLocked(User $owner, array $verifiedScope, array $request): array
            {
                ++$this->calls;
                if (DB::transactionLevel() < 1 || $verifiedScope !== $this->scope || $request['version'] !== 2
                    || $request['accounting_state_digest_v1'] !== str_repeat('a', 64)) {
                    throw ValidationException::withMessages(['revision' => 'Synthetic test double rejection']);
                }
                return $this->facts;
            }
        };
        app()->instance(StatementRevisionActivationValidatorV2::class, $double);
        return $double;
    }

    public function test_unbound_validator_and_incomplete_partition_fail_closed(): void
    {
        [$args, , , $scope] = $this->fixture();
        $service = app(StatementRevisionActivationIntentV2::class);
        self::assertFalse(app()->bound(StatementRevisionActivationValidatorV2::class));
        $this->reject(fn () => $service->record(...$args));
        $double = $this->bindSyntheticValidator($scope);
        $this->reject(fn () => $service->record(...array_replace($args, [9 => [$args[9][0]]])));
        self::assertSame(0, $double->calls);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_versions_share_command_identity_and_historical_replay_is_not_activation(): void
    {
        [$v2, $v1, $doc, $scope] = $this->fixture();
        $double = $this->bindSyntheticValidator($scope);
        $one = app(StatementRevisionActivationIntent::class);
        $two = app(StatementRevisionActivationIntentV2::class);
        $first = $one->record(...$v1);
        $this->reject(fn () => $two->record(...$v2));
        $v2[1] = (string) Str::uuid();
        $second = $two->record(...$v2);
        $this->reject(fn () => $one->record(...array_replace($v1, [1 => $v2[1]])));
        self::assertNotSame($first['id'], $second['id']);
        foreach (['identity_promoted', 'activation_authority', 'posting_authority'] as $flag) {
            self::assertFalse($second[$flag]);
        }
        $row = DB::table('statement_revision_activation_intents')->where('id', $second['id'])->first();
        $plain = Crypt::decryptString($row->encrypted_evidence);
        $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(2, $payload['request']['version']);
        self::assertSame($v2[8], $payload['request']['correction_proof_digest_v2']);
        self::assertSame($row->evidence_digest, hash('sha256', $plain));
        self::assertSame($row->request_digest, hash('sha256', json_encode($payload['request'], JSON_THROW_ON_ERROR)));
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        $v2[9] = array_reverse($v2[9]);
        self::assertSame(array_replace($second, ['replayed' => true]), $two->record(...$v2));
        self::assertSame(array_replace($first, ['replayed' => true]), $one->record(...$v1));
        $this->reject(fn () => $two->record(...array_replace($v2, [8 => str_repeat('b', 64)])));
        self::assertSame(1, $double->calls);
        $this->assertDatabaseCount('statement_revision_activation_intents', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_proof_digest_mismatch_and_rollback_leave_no_intent(): void
    {
        [$args, , , $scope] = $this->fixture();
        $double = $this->bindSyntheticValidator($scope);
        $service = app(StatementRevisionActivationIntentV2::class);
        $this->reject(fn () => $service->record(...array_replace($args, [8 => str_repeat('b', 64)])));
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        DB::beginTransaction();
        try {
            $service->record(...$args);
            $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        } finally {
            DB::rollBack();
        }
        self::assertSame(2, $double->calls);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_fresh_intent_inside_transaction_locks_documents_before_owner_and_replay_stays_owner_only(): void
    {
        [$args, , , $scope] = $this->fixture();
        $double = $this->bindSyntheticValidator($scope);
        $service = app(StatementRevisionActivationIntentV2::class);
        DB::beginTransaction();
        try {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $first = $service->record(...$args);
            $locks = $this->lockedTables(DB::getQueryLog());
            self::assertNotEmpty($locks);
            self::assertSame('financial_documents', $locks[0]);
            self::assertContains('users', $locks);
            self::assertLessThan(array_search('users', $locks, true), array_search('financial_documents', $locks, true));
            DB::flushQueryLog();
            self::assertSame(array_replace($first, ['replayed' => true]), $service->record(...$args));
            self::assertSame(['users'], $this->lockedTables(DB::getQueryLog()));
            self::assertSame(1, $double->calls);
            $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
            DB::rollBack();
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
    }

    public function test_fresh_v2_nonposting_is_held_even_with_synthetic_validator(): void
    {
        [$args, , , $scope] = $this->fixture();
        $double = $this->bindSyntheticValidator($scope);
        $args[9][0]['code'] = 'non_posting_evidence';
        $this->reject(fn () => app(StatementRevisionActivationIntentV2::class)->record(...$args));
        self::assertSame(0, $double->calls);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_nonempty_correction_facts_are_pinned_and_pairs_checked_before_recording(): void
    {
        [$args, , , $scope] = $this->fixture();
        $original = (string) Str::uuid();
        $correction = (string) Str::uuid();
        $retired = $args[9][1]['row_id'];
        // Explicitly synthetic facts, not actual P3 reservations or postings.
        $facts = [[
            'original_posting_id' => $original, 'correction_id' => $correction,
            'basis' => 'source_invalidated', 'inverse_verified' => true,
            'source_membership' => 'all_posting_sources_in_scope', 'source_count' => 1,
            'covered_source_count' => 1, 'disposition_authority' => false,
        ]];
        $args[9][1]['code'] = 'corrected_consumed';
        $args[9][1]['proof'] = [
            'source_row_id' => $retired, 'canonical_row_id' => $retired,
            'original_posting_id' => $original, 'correction_id' => $correction,
        ];
        $args[8] = StatementRevisionActivationProofV2::digest((int) $args[0]->id,
            $scope['asset_id'], $args[2], $args[3], $args[5], $args[4], $args[6],
            $scope['scope_digest'], $args[7], $facts);
        $double = $this->bindSyntheticValidator($scope, $facts);
        $service = app(StatementRevisionActivationIntentV2::class);
        $wrong = $args;
        $wrong[9][1]['proof']['correction_id'] = (string) Str::uuid();
        $this->reject(fn () => $service->record(...$wrong));
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $receipt = $service->record(...$args);
        $stored = DB::table('statement_revision_activation_intents')->where('id', $receipt['id'])->first();
        self::assertNotNull($stored);
        $payload = json_decode(Crypt::decryptString($stored->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($args[8], $payload['request']['correction_proof_digest_v2']);
        self::assertSame(StatementRevisionActivationProofV2::dispositions($args[9]), $payload['request']['dispositions']);
        self::assertFalse($receipt['activation_authority']);
        self::assertFalse($receipt['posting_authority']);
        self::assertSame(array_replace($receipt, ['replayed' => true]), $service->record(...$args));
        self::assertSame(2, $double->calls);
        $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_historical_replay_does_not_require_current_validator_or_document_eligibility(): void
    {
        [$args, , $doc, $scope] = $this->fixture();
        $double = $this->bindSyntheticValidator($scope);
        $service = app(StatementRevisionActivationIntentV2::class);
        $first = $service->record(...$args);
        $stored = DB::table('statement_revision_activation_intents')->where('id', $first['id'])->first();
        self::assertNotNull($stored);

        // A historical receipt is not a new authorization. The current
        // validator may have been withdrawn after the original record.
        app()->forgetInstance(StatementRevisionActivationValidatorV2::class);
        self::assertFalse(app()->bound(StatementRevisionActivationValidatorV2::class));
        self::assertSame(array_replace($first, ['replayed' => true]), $service->record(...$args));
        $fresh = array_replace($args, [1 => (string) Str::uuid()]);
        $this->reject(fn () => $service->record(...$fresh));

        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertSame(array_replace($first, ['replayed' => true]), $service->record(...$args));
        $this->reject(fn () => $service->record(...array_replace($args, [8 => str_repeat('b', 64)])));
        $after = DB::table('statement_revision_activation_intents')->where('id', $first['id'])->first();
        self::assertEquals($stored, $after);
        self::assertSame(1, $double->calls);
        self::assertFalse($first['identity_promoted']);
        self::assertFalse($first['activation_authority']);
        self::assertFalse($first['posting_authority']);
        $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_verified_scope_callback_is_nested_but_read_scope_returns_to_caller_boundary(): void
    {
        [$args, , , $scope] = $this->fixture();
        $review = app(StatementRevisionReview::class);
        $baseline = DB::transactionLevel();

        DB::transaction(function () use ($review, $args, $scope, $baseline): void {
            $outer = DB::transactionLevel();
            self::assertSame($baseline + 1, $outer);
            $read = $review->consumptionScope($args[0], $args[2]);
            self::assertSame($scope, $read);
            self::assertSame($outer, DB::transactionLevel());

            // Diagnostic only: a future level-one retained authorization
            // guard cannot be called inside this additional transaction.
            $observed = $review->withVerifiedConsumptionScope(
                $args[0], $args[2], $args[3], $args[6],
                function (array $verified) use ($scope, $outer): int {
                    self::assertSame($scope, $verified);
                    self::assertSame($outer + 1, DB::transactionLevel());
                    return DB::transactionLevel();
                }
            );
            self::assertSame($outer + 1, $observed);
            self::assertSame($outer, DB::transactionLevel());
        });
        self::assertSame($baseline, DB::transactionLevel());
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_failed_fresh_validation_never_persists_and_exact_retry_can_be_reviewed_again(): void
    {
        [$args, , , $scope] = $this->fixture();
        $validator = new class($scope) implements StatementRevisionActivationValidatorV2 {
            public int $calls = 0;

            public function __construct(private array $scope) {}

            public function validateLocked(User $owner, array $verifiedScope, array $request): array
            {
                if ($verifiedScope !== $this->scope || DB::transactionLevel() < 1
                    || DB::table('statement_revision_activation_intents')->where('user_id', $owner->getKey())->exists()) {
                    throw new \LogicException('Unexpected synthetic validation boundary.');
                }
                if (++$this->calls === 1) {
                    throw ValidationException::withMessages(['revision' => 'Synthetic validation denial']);
                }

                return [];
            }
        };
        app()->instance(StatementRevisionActivationValidatorV2::class, $validator);
        $service = app(StatementRevisionActivationIntentV2::class);
        $baseline = DB::transactionLevel();
        $this->reject(fn () => $service->record(...$args));
        self::assertSame($baseline, DB::transactionLevel());
        self::assertSame(1, $validator->calls);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);

        $receipt = $service->record(...$args);
        self::assertFalse($receipt['replayed']);
        self::assertFalse($receipt['activation_authority']);
        self::assertFalse($receipt['posting_authority']);
        self::assertSame(2, $validator->calls);
        $row = DB::table('statement_revision_activation_intents')->where('id', $receipt['id'])->first();
        self::assertNotNull($row);
        self::assertSame(array_replace($receipt, ['replayed' => true]), $service->record(...$args));
        self::assertSame(2, $validator->calls);
        self::assertEquals($row, DB::table('statement_revision_activation_intents')->where('id', $receipt['id'])->first());
        self::assertSame($baseline, DB::transactionLevel());
        $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_joint_document_lock_scope_includes_owned_payroll_without_expanding_statement_graph(): void
    {
        [$args, , $statement, $scope] = $this->fixture();
        $owner = $args[0];
        $linkPayroll = function (User $user): string {
            $registry = new SalaryObligationRegistry();
            $employment = (string) Str::uuid();
            $registry->declareEmployment($user, $employment, (string) Str::uuid());
            $obligation = $registry->record($user, $employment, '2042-08', 'regular',
                null, null, '2042-08-01', 0, 'Synthetic obligation');
            $text = "Busta paga\nCompetenza: 08/2042\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 13,42\nNetto a pagare: 9,17";
            $doc = app(DocumentIngestionService::class)->ingest($user,
                UploadedFile::fake()->createWithContent('synthetic-payroll.txt', $text));
            app(DocumentProcessingService::class)->process($user, $doc->id);
            app(DocumentReviewService::class)->decide($user, $doc->id, 1, 'confirm');
            (new ReviewedSalaryPayrollLink())->link($user, $obligation['obligation_id'], $doc->id,
                1, 0, 'EUR', 'Synthetic payroll association');

            return $doc->id;
        };
        $payroll = $linkPayroll($owner);
        $foreignPayroll = $linkPayroll(User::factory()->create());
        $joint = [$statement, $payroll];
        sort($joint, SORT_STRING);
        $dependencies = new StatementRevisionDependencies();
        self::assertSame([$statement], $dependencies->documentScope($owner));
        self::assertSame($joint, $dependencies->jointDocumentScope($owner));
        self::assertNotContains($foreignPayroll, $joint);

        $review = app(StatementRevisionReview::class);
        $baseline = DB::transactionLevel();
        foreach ([false, true] as $includeScope) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            try {
                $report = $review->activationPrerequisites($owner, $args[2], $includeScope);
                $queries = DB::getQueryLog();
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            $locks = $this->lockedTables($queries);
            self::assertSame('financial_documents', $locks[0]);
            self::assertSame('users', $locks[1]);
            $first = array_values(array_filter($queries, static fn (array $query): bool =>
                str_contains(strtolower($query['query']), 'for update')
                && str_contains(strtolower($query['query']), 'from "financial_documents"')))[0];
            self::assertSame($includeScope ? $joint : [$statement], array_slice($first['bindings'], 1));
            self::assertStringContainsString('order by "id" asc', strtolower($first['query']));
            self::assertFalse($report['activation_allowed']);
            self::assertFalse($report['posting_authority']);
            self::assertSame($baseline, DB::transactionLevel());
        }
        self::assertSame($scope, $review->consumptionScope($owner, $args[2]));
        $this->assertDatabaseCount('statement_revision_reviews', 1);
        $this->assertDatabaseCount('salary_payroll_links', 2);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_read_only_correspondence_verification_does_not_reenter_writer_or_relock_documents(): void
    {
        [$args, , $document, $scope] = $this->fixture();
        $review = app(StatementRevisionReview::class);
        $receipt = DB::table('statement_revision_reviews')->where('id', $scope['review_id'])->first();
        self::assertNotNull($receipt);
        $payload = json_decode(Crypt::decryptString($receipt->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
        $baseline = DB::transactionLevel();

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            self::assertSame($scope, $review->consumptionScope($args[0], $args[2]));
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        self::assertSame(['financial_documents', 'users'], $this->lockedTables($queries));
        foreach ($queries as $query) {
            self::assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|truncate)\b/i', $query['query']);
        }
        self::assertSame($baseline, DB::transactionLevel());
        self::assertEquals($receipt, DB::table('statement_revision_reviews')->where('id', $receipt->id)->first());

        $replay = $review->record($args[0], $payload['current_import_id'], $payload['previous_import_id'],
            $payload['mapping'], $payload['retired'], $payload['reason']);
        self::assertTrue($replay['replayed']);
        self::assertSame($receipt->id, $replay['id']);
        self::assertEquals($receipt, DB::table('statement_revision_reviews')->where('id', $receipt->id)->first());

        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        self::assertNull($review->consumptionScope($args[0], $args[2]));
        self::assertSame('revision_review_recorded', $review->status($args[0], $args[2])['status']);
        self::assertEquals($receipt, DB::table('statement_revision_reviews')->where('id', $receipt->id)->first());
        $this->assertDatabaseCount('statement_revision_reviews', 1);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_verified_scope_locks_and_callback_share_one_transaction_boundary(): void
    {
        [$args, , , $scope] = $this->fixture();
        $review = app(StatementRevisionReview::class);
        $baseline = DB::transactionLevel();
        $levels = [];
        $collect = true;
        DB::listen(function (\Illuminate\Database\Events\QueryExecuted $event) use (&$levels, &$collect): void {
            if ($collect && str_contains(strtolower($event->sql), 'for update')) {
                $levels[] = $event->connection->transactionLevel();
            }
        });
        try {
            $observed = $review->withVerifiedConsumptionScope(
                $args[0], $args[2], $args[3], $args[6],
                function (array $verified) use ($scope, $baseline): int {
                    self::assertSame($scope, $verified);
                    self::assertSame($baseline + 1, DB::transactionLevel());
                    return DB::transactionLevel();
                }
            );
            self::assertSame($baseline + 1, $observed);
            self::assertSame([$observed, $observed], $levels);
            self::assertSame($baseline, DB::transactionLevel());

            $levels = [];
            $called = false;
            $this->reject(function () use ($review, $args, &$called): void {
                $review->withVerifiedConsumptionScope(
                    $args[0], $args[2], $args[3], str_repeat('f', 64),
                    function () use (&$called): void {
                        $called = true;
                    }
                );
            });
            self::assertFalse($called);
            self::assertSame([$observed, $observed], $levels);
            self::assertSame($baseline, DB::transactionLevel());
        } finally {
            $collect = false;
        }
        self::assertSame($scope, $review->consumptionScope($args[0], $args[2]));
        $this->assertDatabaseCount('statement_revision_reviews', 1);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    private function lockedTables(array $queries): array
    {
        $tables = [];
        foreach ($queries as $query) {
            $sql = strtolower($query['query']);
            if (str_contains($sql, 'for update')
                && preg_match('/\bfrom\s+"(financial_documents|users)"/', $sql, $match)) {
                $tables[] = $match[1];
            }
        }
        return $tables;
    }

    private function reject(\Closure $command): void
    {
        try {
            $command();
            self::fail('Invalid V2 intent accepted.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }
}
