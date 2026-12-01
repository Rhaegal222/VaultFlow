<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CurrentStatementCoverage;
use App\Services\Reconciliation\StatementCompletenessService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StatementCompletenessServiceTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic coverage account', 'type' => 'LIQUIDITY']);
    }

    private function stage(User $owner, Asset $asset, string $start, string $end, string $label): void
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: $start - $end\nValuta: EUR\nSaldo iniziale: 8,00\nSaldo finale: 7,00\nTotale entrate: 0,00\nTotale uscite: 1,00\n20/02/2044|20/02/2044|$label|1,00|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('coverage.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
    }

    public function test_unknown_and_missing_scope_never_imply_zero_or_complete(): void
    {
        $owner = User::factory()->create();
        $service = new StatementCompletenessService();
        $range = new DateRange('2044-02-01', '2044-02-29');
        foreach ([null, []] as $scope) {
            $result = $service->evaluate($owner, $range, $scope);
            $this->assertFalse($result['scope_known']);
            $this->assertSame('unknown', $result['source_status']);
            $this->assertNull($result['posted_status']);
        }
        $result = $service->evaluate($owner, $range, [$this->asset($owner)->id]);
        $this->assertTrue($result['scope_known']);
        $this->assertSame('unobserved', $result['resolved_status']);
    }

    public function test_every_required_account_must_cover_the_entire_interval(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $service = new StatementCompletenessService();
        $range = new DateRange('2044-02-01', '2044-02-29');
        $this->stage($owner, $a, '01/02/2044', '29/02/2044', 'Synthetic A');
        $missing = $service->evaluate($owner, $range, [$a->id, $b->id]);
        $this->assertSame('partial', $missing['source_status']);
        $this->assertSame('unobserved', $missing['accounts'][$b->id]['source']['status']);
        $this->stage($owner, $b, '01/02/2044', '29/02/2044', 'Synthetic B');
        $full = $service->evaluate($owner, $range, [$b->id, $a->id]);
        $this->assertSame('complete', $full['source_status']);
        $this->assertSame('complete', $full['resolved_status']);
        $this->assertCount(1, $full['accounts'][$a->id]['source_revision_ids']);
        $this->assertNull($full['posted_status']);
        $this->stage($owner, $b, '15/02/2044', '29/02/2044', 'Synthetic conflicting overlap');
        $overlap = $service->evaluate($owner, $range, [$a->id, $b->id]);
        $this->assertSame('complete', $overlap['source_status']);
        $this->assertSame('partial', $overlap['resolved_status']);
        $this->assertSame('partial', $overlap['accounts'][$b->id]['review_required']['status']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_foreign_account_is_rejected(): void
    {
        $owner = User::factory()->create();
        $foreign = $this->asset(User::factory()->create());
        $this->expectException(ValidationException::class);
        (new StatementCompletenessService())->evaluate($owner, new DateRange('2044-02-01', '2044-02-29'), [$foreign->id]);
    }

    public function test_account_identifier_case_does_not_change_current_coverage(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $range = new DateRange('2044-02-01', '2044-02-29');
        $this->stage($owner, $account, '01/02/2044', '29/02/2044', 'Synthetic case-invariant coverage');
        $upper = strtoupper($account->id);
        $this->assertNotSame($account->id, $upper);

        $coverage = new CurrentStatementCoverage();
        $canonical = $coverage->forAccount($owner, $account->id, $range);
        $this->assertSame('complete', $canonical['source']['status']);
        $this->assertSame('complete', $canonical['resolved_evidence']['status']);
        $this->assertCount(1, $canonical['source_revision_ids']);
        $this->assertEquals($canonical, $coverage->forAccount($owner, $upper, $range));
        $aggregate = (new StatementCompletenessService())->evaluate($owner, $range, [$upper]);
        $this->assertSame([$account->id], array_keys($aggregate['accounts']));
        $this->assertEquals($canonical, $aggregate['accounts'][$account->id]);
        $this->assertNull($aggregate['posted_status']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_case_variant_of_foreign_account_remains_rejected(): void
    {
        $owner = User::factory()->create();
        $foreign = $this->asset(User::factory()->create());
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new CurrentStatementCoverage())->forAccount($owner, strtoupper($foreign->id),
            new DateRange('2044-02-01', '2044-02-29'));
    }

    public function test_case_variants_cannot_duplicate_required_account_scope(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $this->expectException(ValidationException::class);
        (new StatementCompletenessService())->evaluate($owner, new DateRange('2044-02-01', '2044-02-29'),
            [$account->id, strtoupper($account->id)]);
    }

}
