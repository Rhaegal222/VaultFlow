<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingRequest;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementOverlapReview;
use App\Services\Reconciliation\StagedTransferReconciliation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ReconciledLedgerPostingTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, Asset $asset, bool $credit, string $end = '31/03/2024', string $date = '12/02/2024'): array
    {
        $closing = $credit ? '8,19' : '6,01';
        $income = $credit ? '1,09' : '0,00';
        $expense = $credit ? '0,00' : '1,09';
        $row = $credit ? '|1,09' : '1,09|';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/01/2024 - $end\nValuta: EUR\nSaldo iniziale: 7,10\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n$date|$date|Synthetic transfer|$row";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('transfer.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        return [DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->value('id'), $doc->id, $receipt->id];
    }

    private function setupPair(string $creditDate = '12/02/2024', string $debitDate = '12/02/2024'): array
    {
        $owner = User::factory()->create();
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic source', 'type' => 'LIQUIDITY']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic destination', 'type' => 'LIQUIDITY']);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open-a', LedgerOperation::Opening, $a->id, new MinorAmount(710, 'EUR', 2), '2024-01-01'));
        $journal->post($owner, new ManualLedgerCommand('open-b', LedgerOperation::Opening, $b->id, new MinorAmount(710, 'EUR', 2), '2024-01-01'));
        [$out, $doc] = $this->stage($owner, $a, false, date: $debitDate);
        [$in] = $this->stage($owner, $b, true, date: $creditDate);
        $pair = (new StagedTransferReconciliation())->confirmExact($owner, $out, $in);

        return [$owner, $a, $b, $out, $in, $doc, $pair['id']];
    }

    public function test_confirmed_document_pair_posts_once_with_all_source_aliases(): void
    {
        [$owner, $a, $b, $out, $in, , $pair] = $this->setupPair();
        [$alias, , $import] = $this->stage($owner, $a, false, '30/04/2024');
        (new StatementOverlapReview())->review($owner, $import, [$alias => $out], 'Synthetic reviewed duplicate');
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $receipt = $port->post($request);
        self::assertFalse($receipt->replayed);
        self::assertSame(601, $journal->balance($owner, $a->id)->minor);
        self::assertSame(819, $journal->balance($owner, $b->id)->minor);
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'reconciliation_id' => $pair, 'provenance' => 'p2_reconciled']);
        $this->assertDatabaseCount('ledger_posting_sources', 3);
        $this->assertDatabaseHas('ledger_posting_sources', ['source_row_id' => $alias, 'canonical_row_id' => $out, 'posting_id' => $receipt->postingId]);
        self::assertTrue($port->post($request)->replayed);
        self::assertSame($receipt->postingId, $port->post($request)->postingId);
        foreach ([
            fn () => $port->post($journal->prepareReconciledTransfer($owner, $in, 'other-key')),
            fn () => $journal->prepareReconciledTransfer($owner, $alias, 'alias-key'),
            fn () => $journal->reverse($owner, $receipt->postingId, 'reverse', '2024-02-13', 'Synthetic correction'),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Expected restricted command.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 3);
            }
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_held_revision_consumption_finds_both_attestations_and_rejects_foreign_source(): void
    {
        $this->heldRevisionScenario(false);
    }

    public function test_verified_p2_scope_consumes_cross_account_history_under_joint_locks(): void
    {
        self::assertTrue(method_exists(\App\Services\Reconciliation\StatementRevisionReview::class, 'withVerifiedConsumptionScope'),
            'The integrated P2/P3 producer callback is a mandatory gate.');
        $this->heldRevisionScenario(true);
    }

    private function heldRevisionScenario(bool $verified): void
    {
        $owner = User::factory()->create();
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic debit account', 'type' => 'LIQUIDITY']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic credit account', 'type' => 'LIQUIDITY']);
        $journal = app(LedgerJournal::class);
        foreach ([$a, $b] as $asset) {
            $journal->post($owner, new ManualLedgerCommand('open-'.$asset->id, LedgerOperation::Opening,
                $asset->id, new MinorAmount(710, 'EUR', 2), '2024-01-01'));
        }
        [$out, $doc, $first] = $this->stage($owner, $a, false, '31/01/2024', '12/01/2024');
        [$in, $otherDoc, $otherImport] = $this->stage($owner, $b, true, '31/01/2024', '13/01/2024');
        (new StagedTransferReconciliation())->confirmExact($owner, $out, $in);
        $posting = app(FinancialPostingPort::class)->post($journal->prepareReconciledTransfer($owner, $out, 'pair'));
        $verify = app(\App\Services\Accounting\AccountingPeriodVerificationService::class);
        $left = $verify->closeVerifiedMonth($owner, $a->id, '2024-01', 'left', 'Synthetic verification');
        $right = $verify->closeVerifiedMonth($owner, $b->id, '2024-01', 'right', 'Synthetic verification');
        $leftSnapshot = $verify->snapshot($owner, $a->id, '2024-01');
        $rightSnapshot = $verify->snapshot($owner, $b->id, '2024-01');

        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc);
        app(DocumentReviewService::class)->decide($owner, $doc, 2, 'confirm');
        $next = app(StatementImportApplication::class)->import($owner, $doc, 2, $a->id);
        $newRow = DB::table('statement_import_rows')->where('statement_import_id', $next->id)->value('id');
        (new \App\Services\Reconciliation\StatementRevisionReview())->record(
            $owner, $next->id, $first, [$newRow => $out], [], 'Synthetic correspondence');
        $extraction = DB::table('statement_imports')->where('id', $next->id)->value('document_extraction_id');
        $service = app(\App\Services\Accounting\HeldRevisionConsumption::class);

        $unknown = $service->inspect($owner, $a->id, $next->id, $extraction, null);
        self::assertNull($unknown['historical_attestations']);
        self::assertNull($unknown['correction_evidence']);
        self::assertArrayNotHasKey('accounting_state_digest', $unknown);
        $empty = $service->inspect($owner, $a->id, $next->id, $extraction, [$newRow]);
        self::assertSame([], $empty['historical_attestations']);
        $partial = $service->inspect($owner, $a->id, $next->id, $extraction, [$out]);
        $receipts = array_column($partial['historical_attestations'], null, 'verification_id');
        self::assertCount(2, $receipts);
        self::assertSame($first, $receipts[$left['id']]['import_id']);
        self::assertSame($otherImport, $receipts[$right['id']]['import_id']);
        self::assertTrue($receipts[$left['id']]['matched_by_import']);
        self::assertFalse($receipts[$right['id']]['matched_by_import']);
        foreach ($receipts as $receipt) {
            self::assertSame([$posting->postingId], $receipt['matched_posting_ids']);
        }
        self::assertSame('unknown', $partial['graph_completeness']);
        // Add an unrelated but owned reviewed payroll document through the
        // real acquisition and reconciliation path. It belongs to the lock
        // union, not the historical statement graph or its consumed IDs.
        $salary = new \App\Services\Reconciliation\SalaryObligationRegistry();
        $employment = (string) \Illuminate\Support\Str::uuid();
        $salary->declareEmployment($owner, $employment, (string) \Illuminate\Support\Str::uuid());
        $obligation = $salary->record($owner, $employment, '2023-11', 'regular',
            365, null, '2023-11-01', 0, 'Synthetic obligation');
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $payrollDoc = $this->postJson('/api/v1/payslips', ['text' => "Busta paga\nCompetenza: 11/2023\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 5,91\nNetto a pagare: 3,65"])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$payrollDoc.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$payrollDoc.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        (new \App\Services\Reconciliation\ReviewedSalaryPayrollLink())->link(
            $owner, $obligation['obligation_id'], $payrollDoc, 1, 0, 'EUR', 'Synthetic payroll association');

        $expectedDocs = [$doc, $otherDoc, $payrollDoc];
        sort($expectedDocs, SORT_STRING);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $full = $service->inspect($owner, $a->id, $next->id, $extraction, [$out, $in, $newRow]);
            $locks = [];
            $documentBindings = [];
            foreach (DB::getQueryLog() as $query) {
                if (preg_match('/\bfrom "([a-z_]+)".*\bfor update\b/i', $query['query'], $parts)) {
                    $locks[] = $parts[1];
                    if ($parts[1] === 'financial_documents') {
                        $documentBindings = array_slice($query['bindings'], 1);
                        self::assertStringContainsString('order by "id" asc', strtolower($query['query']));
                    }
                }
            }
            self::assertSame(['financial_documents', 'users', 'assets'], $locks);
            self::assertSame($expectedDocs, $documentBindings);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        self::assertCount(2, $full['consumed_sources']);
        self::assertSame([], $full['correction_evidence']);
        self::assertSame([$posting->postingId], array_values(array_unique(array_column($full['consumed_sources'], 'original_posting_id'))));
        foreach ($full['historical_attestations'] as $receipt) {
            self::assertTrue($receipt['matched_by_import']);
        }
        $producer = app(\App\Services\Reconciliation\StatementRevisionReview::class);
        $scope = null;
        if ($verified) {
            $scope = $producer->consumptionScope($owner, $next->id);
            self::assertNotNull($scope);
            $joint = $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint']);
            self::assertSame($scope['scope_digest'], $joint['scope_digest']);
            self::assertSame($scope['graph_fingerprint'], $joint['graph_fingerprint']);
            $accountingPin = $joint['accounting_state_digest'];
            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $accountingPin);
            $expectedPin = hash('sha256', json_encode([
                1, 'held_revision_accounting_state', (int) $owner->getKey(), $a->id, $next->id,
                $extraction, $scope['current_revision'], $joint['review_id'], $scope['graph_fingerprint'],
                $scope['scope_digest'], $joint['affected_import_ids'], $full['consumed_sources'],
                $full['historical_attestations'],
            ], JSON_THROW_ON_ERROR));
            self::assertSame($expectedPin, $accountingPin);
            self::assertSame($joint, $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint'], $accountingPin));
            self::assertSame('p2_verified_historical_scope', $joint['scope_authentication']);
            self::assertSame('unknown', $joint['graph_completeness']);
            self::assertSame($full['consumed_sources'], $joint['consumed_sources']);
            self::assertSame($full['historical_attestations'], $joint['historical_attestations']);
            self::assertFalse($joint['posting_authority']);
            self::assertFalse($joint['replacement_authority']);
            self::assertFalse($joint['activation_authority']);
            self::assertFalse($joint['identity_promoted']);
            foreach ([
                fn () => $service->inspectVerified($owner, $next->id, $extraction, str_repeat('0', 64)),
                fn () => $service->inspectVerified($owner, $next->id, (string) \Illuminate\Support\Str::uuid(), $scope['graph_fingerprint']),
                fn () => $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint'], str_repeat('0', 64)),
                fn () => $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint'], 'not-a-digest'),
            ] as $invalid) {
                try {
                    $invalid();
                    self::fail('Mismatched verified scope accepted.');
                } catch (ValidationException) {
                    $this->assertDatabaseCount('ledger_postings', 3);
                }
            }
        } elseif (! method_exists($producer, 'withVerifiedConsumptionScope')) {
            try {
                $service->inspectVerified($owner, $next->id, $extraction, str_repeat('a', 64));
                self::fail('Unavailable producer accepted.');
            } catch (ValidationException $error) {
                self::assertSame(['Verified P2 consumption scope is not available on this candidate.'], $error->errors()['revision']);
            }
        }
        $foreign = User::factory()->create();
        $foreignAsset = Asset::create(['user_id' => $foreign->id, 'name' => 'Synthetic unrelated account', 'type' => 'LIQUIDITY']);
        [$foreignRow] = $this->stage($foreign, $foreignAsset, false, '31/01/2024', '12/01/2024');
        try {
            $service->inspect($owner, $a->id, $next->id, $extraction, [$out, $foreignRow]);
            self::fail('Foreign source accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_postings', 3);
            $this->assertDatabaseCount('ledger_period_verifications', 2);
        }

        if ($verified) {
            try {
                $service->inspectVerified($foreign, $next->id, $extraction, $scope['graph_fingerprint']);
                self::fail('Foreign owner accepted with a valid verified scope pin.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
                self::assertSame(404, $error->getStatusCode());
                $this->assertDatabaseCount('ledger_postings', 3);
                $this->assertDatabaseCount('ledger_period_verifications', 2);
            }
        }

        $corrected = $journal->reverseInvalidated($owner, $posting->postingId, 'correct', '2024-02-01', 'Synthetic correction');
        $after = $service->inspect($owner, $a->id, $next->id, $extraction, [$out, $in, $newRow]);
        self::assertSame($full['historical_attestations'], $after['historical_attestations']);
        self::assertSame($full['scope_digest'], $after['scope_digest']);
        foreach ($after['consumed_sources'] as $source) {
            self::assertSame($corrected->postingId, $source['correction_id']);
        }
        self::assertFalse($after['replacement_authority']);
        $proof = [[
            'original_posting_id' => $posting->postingId, 'correction_id' => $corrected->postingId,
            'basis' => 'source_invalidated', 'inverse_verified' => true,
            'source_membership' => 'all_posting_sources_in_scope', 'source_count' => 2,
            'covered_source_count' => 2, 'disposition_authority' => false,
        ]];
        self::assertSame($proof, $after['correction_evidence']);
        $partialAfter = $service->inspect($owner, $a->id, $next->id, $extraction, [$out]);
        $proof[0]['source_membership'] = 'incomplete_posting_source_scope';
        $proof[0]['covered_source_count'] = 1;
        self::assertSame($proof, $partialAfter['correction_evidence']);
        self::assertFalse($partialAfter['replacement_authority']);
        if ($verified) {
            $jointAfter = $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint']);
            self::assertSame($after['consumed_sources'], $jointAfter['consumed_sources']);
            self::assertSame($after['historical_attestations'], $jointAfter['historical_attestations']);
            self::assertSame($after['correction_evidence'], $jointAfter['correction_evidence']);
            self::assertSame($scope['scope_digest'], $jointAfter['scope_digest']);
            self::assertSame($scope['graph_fingerprint'], $jointAfter['graph_fingerprint']);
            self::assertNotSame($accountingPin, $jointAfter['accounting_state_digest']);
            try {
                $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint'], $accountingPin);
                self::fail('Pre-correction accounting pin accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 4);
                $this->assertDatabaseCount('ledger_posting_sources', 2);
            }
            self::assertSame($jointAfter, $service->inspectVerified($owner, $next->id, $extraction,
                $scope['graph_fingerprint'], $jointAfter['accounting_state_digest']));
            self::assertFalse($jointAfter['activation_authority']);
            $expectedAssets = [$a->id, $b->id];
            sort($expectedAssets, SORT_STRING);
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                $candidate = $producer->withVerifiedConsumptionScope($owner, $next->id, $extraction,
                    $scope['graph_fingerprint'], fn (array $lockedScope): array =>
                        $service->inspectActivationEvidenceLocked($owner, $lockedScope, $jointAfter['accounting_state_digest']));
                $assetLocks = [];
                foreach (DB::getQueryLog() as $query) {
                    if (preg_match('/from "assets".*for update/i', $query['query'])) {
                        $assetLocks[] = array_slice($query['bindings'], 1);
                    }
                }
                self::assertSame([$expectedAssets], $assetLocks);
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            self::assertSame($expectedAssets, $candidate['affected_asset_ids']);
            self::assertSame($jointAfter['accounting_state_digest'], $candidate['accounting_state_digest']);
            self::assertSame($jointAfter['correction_evidence'], $candidate['correction_evidence']);
            self::assertFalse($candidate['disposition_authority']);
            self::assertFalse($candidate['activation_authority']);
            self::assertSame('unknown', $candidate['graph_completeness']);
            // Real verified graph and cross-account reservations. Both rows
            // are retained, so the exact unmatched partition is empty.
            $validator = app(\App\Services\Accounting\HeldRevisionDispositionValidation::class);
            $v2 = ['version' => 2, 'current_import_id' => $next->id, 'extraction_id' => $extraction,
                'review_id' => $scope['review_id'], 'revision' => $scope['current_revision'],
                'graph_fingerprint' => $scope['graph_fingerprint'],
                'accounting_state_digest_v1' => $jointAfter['accounting_state_digest'], 'dispositions' => []];
            $validate = fn (array $command): array => $producer->withVerifiedConsumptionScope($owner, $next->id,
                $extraction, $scope['graph_fingerprint'], fn (array $locked): array => $validator->inspectLocked($owner, $locked, $command));
            self::assertSame($jointAfter['correction_evidence'], $validate($v2));
            foreach ([
                array_replace($v2, ['dispositions' => [['row_id' => $out, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic wrong partition', 'proof' => null]]]),
                array_replace($v2, ['accounting_state_digest_v1' => $accountingPin]),
                array_replace($v2, ['revision' => 1]),
            ] as $invalid) {
                try {
                    $validate($invalid);
                    self::fail('Invalid V2 disposition evidence accepted.');
                } catch (ValidationException) {
                    $this->assertDatabaseCount('ledger_postings', 4);
                }
            }

            $checker = app(\App\Services\Accounting\HeldRevisionCorrectionProof::class);
            // The retained row is used here solely to test proof equality, not
            // to claim it belongs to the reviewed retired partition.
            $direct = array_column($candidate['consumed_sources'], null, 'source_row_id')[$out];
            $checker->assertDirectMatch($out, $direct, $candidate);
            $checker->assertDirectMatch($in, array_column($candidate['consumed_sources'], null, 'source_row_id')[$in], $candidate);
            $partialEvidence = $candidate;
            $partialEvidence['correction_evidence'][0]['source_membership'] = 'incomplete_posting_source_scope';
            $partialEvidence['correction_evidence'][0]['covered_source_count'] = 1;
            foreach ([
                fn () => $checker->assertDirectMatch($out, array_replace($direct, ['correction_id' => $posting->postingId]), $candidate),
                fn () => $checker->assertDirectMatch($newRow, $direct, $candidate),
                fn () => $checker->assertDirectMatch($out, $direct, $partialEvidence),
                fn () => $producer->withVerifiedConsumptionScope($owner, $next->id, $extraction,
                    $scope['graph_fingerprint'], fn (array $lockedScope): array =>
                        $service->inspectActivationEvidenceLocked($owner, $lockedScope, $accountingPin)),
            ] as $invalid) {
                try {
                    $invalid();
                    self::fail('Invalid direct proof or stale state accepted.');
                } catch (ValidationException) {
                    $this->assertDatabaseCount('ledger_postings', 4);
                }
            }

            DB::table('financial_documents')->where('id', $otherDoc)->update(['status' => 'pending']);
            try {
                $service->inspectVerified($owner, $next->id, $extraction, $scope['graph_fingerprint']);
                self::fail('Changed connected document accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 4);
            }
        }
        self::assertSame($leftSnapshot, $verify->snapshot($owner, $a->id, '2024-01'));
        self::assertSame($rightSnapshot, $verify->snapshot($owner, $b->id, '2024-01'));
        $this->assertDatabaseCount('ledger_postings', 4);
        $this->assertDatabaseCount('ledger_posting_sources', 2);
        $this->assertDatabaseCount('ledger_period_verifications', 2);
    }

    public function test_digest_revision_and_foreign_owner_cannot_post(): void
    {
        [$owner, , , $out] = $this->setupPair();
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $foreign = User::factory()->create();
        foreach ([
            new PostingRequest($owner->id, $out, $request->expectedRevisionId, 'post-pair', str_repeat('0', 64)),
            new PostingRequest($owner->id, $out, (string) \Illuminate\Support\Str::uuid(), 'post-pair', $request->payloadDigest),
            new PostingRequest($foreign->id, $out, $request->expectedRevisionId, 'post-pair', $request->payloadDigest),
        ] as $invalid) {
            try {
                $port->post($invalid);
                self::fail('Expected stale or foreign command rejection.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 2);
                $this->assertDatabaseCount('ledger_posting_sources', 0);
            }
        }
    }

    public function test_replay_revalidates_current_document_and_pair(): void
    {
        [$owner, , , $out, , $doc] = $this->setupPair();
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $port->post($request);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        $this->expectException(ValidationException::class);
        $port->post($request);
    }

    public function test_different_booking_dates_conserve_cash_in_transit(): void
    {
        [$owner, $a, $b, $out, , , $pair] = $this->setupPair('13/02/2024');
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $receipt = $port->post($request);
        self::assertTrue($port->post($request)->replayed);
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'reconciliation_id' => $pair,
            'booked_on' => '2024-02-12', 'counter_booked_on' => '2024-02-13']);
        foreach ([
            ['2024-02-11', 710, 710, 0],
            ['2024-02-12', 601, 710, 109],
            ['2024-02-13', 601, 819, 0],
        ] as [$date, $left, $right, $transit]) {
            self::assertSame($left, $journal->balance($owner, $a->id, $date)->minor);
            self::assertSame($right, $journal->balance($owner, $b->id, $date)->minor);
            self::assertSame($transit, $journal->cashInTransit($owner, $date, 'EUR', 2)->minor);
            self::assertSame(1420, $left + $right + $transit);
        }
        self::assertSame(0, $journal->cashInTransit($owner, '2024-02-12', 'USD', 2)->minor);
        self::assertSame(0, $journal->cashInTransit(User::factory()->create(), '2024-02-12', 'EUR', 2)->minor);
        self::assertSame(0, $journal->cashInTransit($owner, '2024-02-12', 'EUR', 2, new \DateTimeImmutable('2000-01-01'))->minor);
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
    }

    public function test_cross_month_pair_respects_individual_account_closure_dates(): void
    {
        [$owner, $a, $b, $out] = $this->setupPair('01/02/2024', '31/01/2024');
        $journal = app(LedgerJournal::class);
        $period = app(\App\Services\Accounting\AccountingPeriodService::class);
        $destinationJanuary = $period->closeJournalMonth($owner, $b->id, '2024-01', 'close-b', 'Synthetic closure');
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        app(FinancialPostingPort::class)->post($request);
        self::assertSame($destinationJanuary, $period->snapshot($owner, $b->id, '2024-01'));
        $sourceJanuary = $period->closeJournalMonth($owner, $a->id, '2024-01', 'close-a', 'Synthetic closure');
        self::assertSame(601, $sourceJanuary['closing_minor']);
        self::assertSame(710, $destinationJanuary['closing_minor']);
        self::assertSame(109, $journal->cashInTransit($owner, '2024-01-31', 'EUR', 2)->minor);
        $destinationFebruary = $period->closeJournalMonth($owner, $b->id, '2024-02', 'close-b-feb', 'Synthetic closure');
        self::assertSame(710, $destinationFebruary['opening_minor']);
        self::assertSame(819, $destinationFebruary['closing_minor']);
    }

    public function test_closed_debit_month_rejects_both_legs_and_source_links(): void
    {
        [$owner, $a, $b, $out] = $this->setupPair('01/02/2024', '31/01/2024');
        $journal = app(LedgerJournal::class);
        app(\App\Services\Accounting\AccountingPeriodService::class)
            ->closeJournalMonth($owner, $a->id, '2024-01', 'close-a', 'Synthetic closure');
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        try {
            app(FinancialPostingPort::class)->post($request);
            self::fail('Closed debit month accepted.');
        } catch (ValidationException) {
            self::assertSame(710, $journal->balance($owner, $a->id)->minor);
            self::assertSame(710, $journal->balance($owner, $b->id)->minor);
            $this->assertDatabaseCount('ledger_postings', 2);
            $this->assertDatabaseCount('ledger_posting_sources', 0);
        }
    }

    public function test_credit_before_debit_requires_review(): void
    {
        [$owner, , , $out] = $this->setupPair('11/02/2024');
        $this->expectException(ValidationException::class);
        app(LedgerJournal::class)->prepareReconciledTransfer($owner, $out, 'post-pair');
    }

    public function test_invalidated_distinct_date_pair_requires_explicit_correction_in_open_month(): void
    {
        [$owner, $a, $b, $out, , $doc] = $this->setupPair('13/02/2024');
        $journal = app(LedgerJournal::class);
        $period = app(\App\Services\Accounting\AccountingPeriodService::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post');
        $receipt = app(FinancialPostingPort::class)->post($request);
        self::assertSame('not_proven_invalidated', $journal->correctionStatus($owner, $receipt->postingId)['status']);
        try {
            $journal->reverseInvalidated($owner, $receipt->postingId, 'invalid', '2024-02-14', 'Synthetic correction');
            self::fail('Valid source correction accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_postings', 3);
        }
        foreach ([$a, $b] as $asset) {
            $period->closeJournalMonth($owner, $asset->id, '2024-01', 'jan-'.$asset->id, 'Synthetic close');
            $period->closeJournalMonth($owner, $asset->id, '2024-02', 'feb-'.$asset->id, 'Synthetic close');
        }
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertSame('requires_correction', $journal->correctionStatus($owner, $receipt->postingId)['status']);
        try {
            $journal->reverseInvalidated($owner, $receipt->postingId, 'closed', '2024-02-14', 'Synthetic correction');
            self::fail('Closed month correction accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_postings', 3);
        }
        $correction = $journal->reverseInvalidated($owner, $receipt->postingId, 'correct', '2024-03-01', 'Synthetic correction');
        self::assertSame(710, $journal->balance($owner, $a->id)->minor);
        self::assertSame(710, $journal->balance($owner, $b->id)->minor);
        self::assertSame(601, $period->snapshot($owner, $a->id, '2024-02')['closing_minor']);
        self::assertSame(819, $period->snapshot($owner, $b->id, '2024-02')['closing_minor']);
        $this->assertDatabaseHas('ledger_postings', ['id' => $correction->postingId, 'reversal_of' => $receipt->postingId,
            'provenance' => 'p2_correction', 'correction_basis' => 'source_invalidated', 'booked_on' => '2024-03-01',
            'effective_on' => '2024-02-12', 'counter_effective_on' => '2024-02-13']);
        self::assertSame('corrected', $journal->correctionStatus($owner, $receipt->postingId)['status']);
        self::assertTrue($journal->reverseInvalidated($owner, $receipt->postingId, 'correct', '2024-03-01', 'Synthetic correction')->replayed);
        $this->assertDatabaseCount('ledger_posting_sources', 2);
        foreach ([
            fn () => $journal->reverseInvalidated($owner, $receipt->postingId, 'another', '2024-03-01', 'Synthetic correction'),
            fn () => app(FinancialPostingPort::class)->post($request),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Duplicate correction or stale posting accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 4);
            }
        }
    }

    public function test_explicit_p2_reversal_is_retained_as_correction_basis(): void
    {
        [$owner, $a, $b, $out, $in, $doc, $pair] = $this->setupPair();
        $journal = app(LedgerJournal::class);
        $posted = app(FinancialPostingPort::class)->post($journal->prepareReconciledTransfer($owner, $out, 'post'));
        $reversed = (new StagedTransferReconciliation())->reverse($owner, $pair, 'Synthetic decision reversal');
        $corrected = $journal->reverseInvalidated($owner, $posted->postingId, 'correct', '2024-02-14', 'Synthetic correction');
        $this->assertDatabaseHas('ledger_postings', ['id' => $corrected->postingId,
            'correction_basis' => 'transfer_reversed', 'correction_reversal_id' => $reversed['id']]);
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        $prior = DB::table('statement_import_rows')->where('id', $out)->value('statement_import_id');
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc);
        app(DocumentReviewService::class)->decide($owner, $doc, 2, 'confirm');
        $next = app(StatementImportApplication::class)->import($owner, $doc, 2, $a->id);
        $newRow = DB::table('statement_import_rows')->where('statement_import_id', $next->id)->value('id');
        (new \App\Services\Reconciliation\StatementRevisionReview())->record(
            $owner, $next->id, $prior, [$newRow => $out], [], 'Synthetic correspondence');
        $extraction = DB::table('statement_imports')->where('id', $next->id)->value('document_extraction_id');
        $evidence = app(\App\Services\Accounting\HeldRevisionConsumption::class)
            ->inspect($owner, $a->id, $next->id, $extraction, [$out, $in, $newRow]);
        self::assertSame([[
            'original_posting_id' => $posted->postingId, 'correction_id' => $corrected->postingId,
            'basis' => 'transfer_reversed', 'inverse_verified' => true,
            'source_membership' => 'all_posting_sources_in_scope', 'source_count' => 2,
            'covered_source_count' => 2, 'disposition_authority' => false,
        ]], $evidence['correction_evidence']);
        self::assertFalse($evidence['replacement_authority']);
        self::assertSame(710, $journal->balance($owner, $a->id)->minor);
        self::assertSame(710, $journal->balance($owner, $b->id)->minor);
        $this->assertDatabaseCount('ledger_posting_sources', 2);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $journal->reverseInvalidated(User::factory()->create(), $posted->postingId, 'foreign', '2024-02-14', 'Synthetic correction');
    }

    public function test_cash_flow_requires_current_evidence_for_both_transfer_legs(): void
    {
        [$owner, $a, $b, $out, $in] = $this->setupPair('13/02/2024');
        $journal = app(LedgerJournal::class);
        app(FinancialPostingPort::class)->post($journal->prepareReconciledTransfer($owner, $out, 'post-flow'));
        $service = app(\App\Services\Accounting\CashFlowClassificationService::class);
        $range = new \App\Data\Reconciliation\DateRange('2024-02-01', '2024-02-29');
        foreach ([[$a, '-109'], [$b, '109']] as [$asset, $amount]) {
            $flow = $service->forAccount($owner, $asset->id, $range);
            self::assertSame(['confirmed_internal_transfer'], array_keys($flow['denominations'][0]['buckets']));
            self::assertSame($amount, $flow['denominations'][0]['buckets']['confirmed_internal_transfer']['net_minor']);
            self::assertNull($flow['complete_external_totals']);
        }
        // A newly reviewed duplicate on the destination is absent from the immutable posting's source set.
        [$alias, , $import] = $this->stage($owner, $b, true, '30/04/2024', '13/02/2024');
        (new StatementOverlapReview())->review($owner, $import, [$alias => $in], 'Synthetic later duplicate');
        foreach ([$a, $b] as $asset) {
            $flow = $service->forAccount($owner, $asset->id, $range);
            self::assertSame(['review_required_posted'], array_keys($flow['denominations'][0]['buckets']));
            self::assertNull($flow['complete_external_totals']);
        }
        $this->assertDatabaseCount('ledger_posting_sources', 2);
        $this->assertDatabaseCount('ledger_postings', 3);
    }

    public function test_transitive_overlap_sources_post_once_and_invalidated_ancestors_never_promote_aliases(): void
    {
        [$owner, $a, $b, $out, $in, $rootDocument] = $this->setupPair('13/02/2024');
        $review = new StatementOverlapReview();
        [$middle, $middleDocument, $middleImport] = $this->stage($owner, $a, false, '30/04/2024');
        $review->review($owner, $middleImport, [$middle => $out], 'Synthetic middle lineage');
        [$last, , $lastImport] = $this->stage($owner, $a, false, '31/05/2024');
        $review->review($owner, $lastImport, [$last => $middle], 'Synthetic transitive lineage');
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $current = $projection->forOwner($owner);
        self::assertSame([], $current['unresolved_import_ids']);
        self::assertCount(2, $current['movements']);
        self::assertEqualsCanonicalizing([$out, $middle, $last], $current['movements'][$out]['source_ids']);
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-chain');
        $posted = $port->post($request);
        self::assertTrue($port->post($request)->replayed);
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        foreach ([$out, $middle, $last] as $source) {
            $this->assertDatabaseHas('ledger_posting_sources', ['posting_id' => $posted->postingId,
                'source_row_id' => $source, 'canonical_row_id' => $out]);
        }
        $this->assertDatabaseHas('ledger_posting_sources', ['posting_id' => $posted->postingId,
            'source_row_id' => $in, 'canonical_row_id' => $in]);
        $service = app(\App\Services\Accounting\CashFlowClassificationService::class);
        $range = new \App\Data\Reconciliation\DateRange('2024-02-01', '2024-02-29');
        $flow = $service->forAccount($owner, $a->id, $range);
        self::assertSame(['confirmed_internal_transfer'], array_keys($flow['denominations'][0]['buckets']));
        self::assertSame('-109', $flow['denominations'][0]['buckets']['confirmed_internal_transfer']['net_minor']);
        self::assertSame('complete', $flow['coverage']['resolved_evidence']['status']);
        self::assertNull($flow['coverage']['posted']);
        // Additional alias on the debit account must also invalidate the original posting basis.
        [$later, , $laterImport] = $this->stage($owner, $a, false, '30/06/2024');
        $review->review($owner, $laterImport, [$later => $last], 'Synthetic additional alias');
        foreach ([$a, $b] as $asset) {
            $observed = $service->forAccount($owner, $asset->id, $range);
            self::assertSame(['review_required_posted'], array_keys($observed['denominations'][0]['buckets']));
            self::assertNull($observed['complete_external_totals']);
        }
        DB::table('financial_documents')->where('id', $middleDocument)->update(['status' => 'pending']);
        $current = $projection->forOwner($owner);
        self::assertEqualsCanonicalizing([$lastImport, $laterImport], $current['unresolved_import_ids']);
        self::assertSame([$out], $current['movements'][$out]['source_ids']);
        self::assertCount(2, $current['movements']);
        DB::table('financial_documents')->where('id', $rootDocument)->update(['status' => 'pending']);
        $current = $projection->forOwner($owner);
        self::assertArrayNotHasKey($out, $current['movements']);
        self::assertArrayNotHasKey($last, $current['movements']);
        self::assertArrayNotHasKey($later, $current['movements']);
        $flow = $service->forAccount($owner, $a->id, $range);
        self::assertSame('complete', $flow['coverage']['source']['status']);
        self::assertSame('unobserved', $flow['coverage']['resolved_evidence']['status']);
        self::assertSame('complete', $flow['coverage']['review_required']['status']);
        self::assertNull($flow['coverage']['posted']);
        self::assertSame(['review_required_posted'], array_keys($flow['denominations'][0]['buckets']));
        self::assertSame('-109', $flow['denominations'][0]['buckets']['review_required_posted']['net_minor']);
        self::assertSame(601, $journal->balance($owner, $a->id)->minor);
        self::assertSame(819, $journal->balance($owner, $b->id)->minor);
        self::assertSame(109, $journal->cashInTransit($owner, '2024-02-12', 'EUR', 2)->minor);
        $this->assertDatabaseCount('ledger_postings', 3);
        $this->assertDatabaseCount('ledger_posting_sources', 4);
        $this->assertDatabaseCount('transactions', 0);
        $this->expectException(ValidationException::class);
        $port->post($request);
    }
}
