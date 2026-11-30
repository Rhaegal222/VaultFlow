<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Support\C73ApplicationCollector;
use Tests\TestCase;

/** C73 A0/A1/A3/A4 subset on the existing P6 source, not full scenario A. */
final class P6C73ApplicationCollectorTest extends TestCase
{
    use RefreshDatabase;

    public function test_collects_actual_staged_receipt_and_import_counts(): void
    {
        $collector = new C73ApplicationCollector();
        $initial = $collector->counts();
        foreach ($initial as $count) {
            self::assertSame(0, $count);
        }

        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 05/2016\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 13,40\nNetto a pagare: 8,75";
        $receipt = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data');
        self::assertIsArray($receipt);
        self::assertArrayHasKey('id', $receipt);
        self::assertArrayHasKey('revision', $receipt);
        self::assertArrayHasKey('status', $receipt);
        self::assertIsString($receipt['id']);
        $id = $receipt['id'];
        $url = '/api/v1/documents/'.$id;
        $staged = $collector->counts();
        $stagedIdentity = $collector->documentIdentityDigest($owner);
        self::assertSame(1, $staged['documents']);
        self::assertSame(0, $staged['postings']);
        self::assertSame(0, $staged['imported_payslips']);
        self::assertSame(0, $staged['extractions']);
        self::assertSame(0, $staged['legacy_transactions']);

        $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->assertJsonPath('data.id', $id);
        self::assertSame($staged, $collector->counts());
        self::assertTrue(hash_equals($stagedIdentity, $collector->documentIdentityDigest($owner)));

        $this->postJson($url.'/process')->assertOk();
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $reviewed = $collector->counts();
        $reviewedIdentity = $collector->documentIdentityDigest($owner);
        self::assertFalse(hash_equals($stagedIdentity, $reviewedIdentity));
        self::assertSame(1, $reviewed['extractions']);
        self::assertSame(1, $reviewed['reviews']);
        self::assertSame(0, $reviewed['imported_payslips']);
        self::assertSame(0, $reviewed['postings']);

        $this->postJson($url.'/import-payslip', ['revision' => 2])->assertUnprocessable();
        self::assertSame($reviewed, $collector->counts());
        self::assertTrue(hash_equals($reviewedIdentity, $collector->documentIdentityDigest($owner)));
        $imported = $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()
            ->assertJsonPath('data.financial_document_id', $id)->assertJsonPath('data.net_amount', '8.75')->json('data.id');
        $after = $collector->counts();
        $importedIdentity = $collector->documentIdentityDigest($owner);
        self::assertFalse(hash_equals($reviewedIdentity, $importedIdentity));
        self::assertSame(1, $after['imported_payslips']);
        self::assertSame(0, $after['postings']);
        self::assertSame(0, $after['legacy_transactions']);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()->assertJsonPath('data.id', $imported);
        self::assertSame($after, $collector->counts());
        self::assertTrue(hash_equals($importedIdentity, $collector->documentIdentityDigest($owner)));

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertNotFound();
        self::assertSame($after, $collector->counts());
        self::assertTrue(hash_equals($importedIdentity, $collector->documentIdentityDigest($owner)));
    }

    public function test_identity_checkpoint_is_owner_scoped_and_changes_on_new_evidence(): void
    {
        $collector = new C73ApplicationCollector();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $emptyOwner = $collector->documentIdentityDigest($owner);
        $emptyOther = $collector->documentIdentityDigest($other);
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 06/2016\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 13,40\nNetto a pagare: 8,75";
        $id = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $ownerIdentity = $collector->documentIdentityDigest($owner);
        self::assertFalse(hash_equals($emptyOwner, $ownerIdentity));
        self::assertTrue(hash_equals($emptyOther, $collector->documentIdentityDigest($other)));

        Sanctum::actingAs($other, ['*']);
        $otherId = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        self::assertNotSame($id, $otherId);
        self::assertFalse(hash_equals($emptyOther, $collector->documentIdentityDigest($other)));
        self::assertTrue(hash_equals($ownerIdentity, $collector->documentIdentityDigest($owner)));
    }

    public function test_collects_unknown_month_and_rejects_foreign_scope(): void
    {
        $collector = new C73ApplicationCollector();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $makeAccount = static fn (User $user) => Asset::create([
            'user_id' => $user->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY', 'balance' => '0.00',
        ]);
        $a = $makeAccount($owner);
        $b = $makeAccount($owner);
        $foreign = $makeAccount($other);
        $before = $collector->counts();
        $observed = $collector->month($owner, [$a->id, $b->id], '2016-04');
        self::assertSame(1, $observed['contract_version']);
        self::assertSame('current_scoped_month', $observed['basis']);
        self::assertSame('2016-04', $observed['month']);
        self::assertSame('EUR', $observed['currency']);
        self::assertSame(2, $observed['scale']);
        self::assertFalse($observed['qualified']);
        self::assertNull($observed['actual']);
        self::assertNotEmpty($observed['blockers']);
        self::assertFalse($observed['posting_authority']);
        self::assertEqualsCanonicalizing([$a->id, $b->id], $observed['required_asset_ids']);
        self::assertSame($before, $collector->counts());

        try {
            $collector->month($owner, [$a->id, $foreign->id], '2016-04');
            self::fail('Foreign scope accepted.');
        } catch (ModelNotFoundException) {
            self::assertSame($before, $collector->counts());
        }
    }
}
