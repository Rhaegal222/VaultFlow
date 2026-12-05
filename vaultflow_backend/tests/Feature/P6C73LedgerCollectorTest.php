<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StagedTransferReconciliation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\C73ApplicationCollector;
use Tests\TestCase;

/** C73 A2/A4 transfer-only subset, using existing internal P6 posting services. */
final class P6C73LedgerCollectorTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, Asset $account, bool $credit): string
    {
        $closing = $credit ? '3,83' : '3,17';
        $income = $credit ? '0,83' : '0,00';
        $expense = $credit ? '0,00' : '0,83';
        $row = $credit ? '|0,83' : '0,83|';
        $date = $credit ? '12/05/2016' : '11/05/2016';
        $opening = $credit ? '3,00' : '4,00';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/05/2016 - 31/05/2016\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n$date|$date|Synthetic transfer|$row";
        $document = app(DocumentIngestionService::class)->ingest($owner,
            UploadedFile::fake()->createWithContent('synthetic-transfer.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $document->id);
        app(DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $document->id, 1, $account->id);
        return DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->value('id');
    }

    public function test_collects_canonical_transfer_provenance_and_replay_identity(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create();
        $makeAccount = static fn (User $user) => Asset::create([
            'user_id' => $user->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY', 'balance' => '0.00',
        ]);
        $a = $makeAccount($owner);
        $b = $makeAccount($owner);
        $c = $makeAccount($foreign);
        $collector = new C73ApplicationCollector();
        $journal = app(LedgerJournal::class);
        $empty = $collector->ledgerCheckpoint($owner);
        self::assertSame(['accounts' => 0, 'postings' => 0, 'entries' => 0, 'sources' => 0], $empty['counts']);
        self::assertNull($collector->canonicalBalance($owner, $a->id, '2016-05-01'));
        foreach ([[$owner, $a, 400, 'open-a'], [$owner, $b, 300, 'open-b'], [$foreign, $c, 5, 'open-c']] as [$user, $asset, $minor, $key]) {
            $journal->post($user, new ManualLedgerCommand($key, LedgerOperation::Opening, $asset->id,
                new MinorAmount($minor, 'EUR', 2), '2016-05-01'));
        }
        $opened = $collector->ledgerCheckpoint($owner);
        $foreignBefore = $collector->ledgerCheckpoint($foreign);
        self::assertSame(['accounts' => 2, 'postings' => 2, 'entries' => 2, 'sources' => 0], $opened['counts']);
        $in = $this->stage($owner, $b, true);
        $out = $this->stage($owner, $a, false);
        $pair = app(StagedTransferReconciliation::class)->confirmExact($owner, $out, $in);
        self::assertTrue($opened === $collector->ledgerCheckpoint($owner));
        $request = $journal->prepareReconciledTransfer($owner, $out, 'synthetic-pair');
        $port = app(FinancialPostingPort::class);
        $receipt = $port->post($request);
        self::assertFalse($receipt->replayed);
        $posted = $collector->ledgerCheckpoint($owner);
        self::assertSame(['accounts' => 2, 'postings' => 3, 'entries' => 4, 'sources' => 2], $posted['counts']);
        self::assertFalse(hash_equals($opened['digest'], $posted['digest']));
        $replay = $port->post($request);
        self::assertTrue($replay->replayed);
        self::assertSame($receipt->postingId, $replay->postingId);
        self::assertSame($posted, $collector->ledgerCheckpoint($owner));
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'reconciliation_id' => $pair['id'],
            'provenance' => 'p2_reconciled']);
        foreach ([$out, $in] as $source) {
            $this->assertDatabaseHas('ledger_posting_sources', ['source_row_id' => $source,
                'canonical_row_id' => $source, 'posting_id' => $receipt->postingId]);
        }
        foreach ([
            ['2016-05-10', '400', '300', '0'],
            ['2016-05-11', '317', '300', '83'],
            ['2016-05-12', '317', '383', '0'],
        ] as [$date, $left, $right, $transit]) {
            self::assertSame($left, $collector->canonicalBalance($owner, $a->id, $date));
            self::assertSame($right, $collector->canonicalBalance($owner, $b->id, $date));
            self::assertSame($transit, $collector->canonicalTransit($owner, $date));
        }
        try {
            $port->post($journal->prepareReconciledTransfer($owner, $in, 'synthetic-other-key'));
            self::fail('Duplicate transfer accepted.');
        } catch (ValidationException) {
            self::assertSame($posted, $collector->ledgerCheckpoint($owner));
        }
        self::assertSame($foreignBefore, $collector->ledgerCheckpoint($foreign));
        self::assertSame('5', $collector->canonicalBalance($foreign, $c->id, '2016-05-12'));
        $this->assertDatabaseCount('transactions', 0);
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
    }
}
