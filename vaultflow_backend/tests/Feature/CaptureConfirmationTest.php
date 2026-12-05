<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\CaptureConfirmationCommand;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\AI\CaptureDraftFields;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\AI\CaptureDraftRegistry;
use App\Services\AI\CaptureDraftReview;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class CaptureConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic confirmation device');
        $owner->withAccessToken(PersonalAccessToken::findToken($pair['access_token']));
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic capture account', 'type' => 'LIQUIDITY']);
        app(LedgerJournal::class)->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening,
            $asset->id, new MinorAmount(71, 'EUR', 2), '2025-02-01'));

        return [$owner, $pair['access_token'], $asset];
    }

    private function draft(User $owner, #[\SensitiveParameter] string $bearer, Asset $asset, string $kind = 'deposit', bool $review = true): array
    {
        $fields = CaptureDraftFields::fromFields([
            'kind' => $kind, 'asset_id' => $asset->id, 'amount_minor' => '23',
            'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2025-02-02',
        ]);
        $draft = app(CaptureDraftRegistry::class)->create($owner, $fields, true);
        if ($review) {
            app(CaptureDraftReview::class)->review($owner, $bearer, $draft['draft_id'], 1, $draft['payload_digest'], true);
        }

        return [$fields, $draft, new CaptureConfirmationCommand($draft['draft_id'], 1, $draft['payload_digest'], true)];
    }

    private function deny(\Closure $attempt): void
    {
        try {
            $attempt();
            self::fail('Invalid capture confirmation accepted.');
        } catch (ValidationException|AuthenticationException $error) {
            self::assertTrue(true);
        }
    }

    public function test_reviewed_deposit_and_withdrawal_post_once_with_exact_receipt_and_digest(): void
    {
        [$owner, $bearer, $asset] = $this->fixture();
        $journal = app(LedgerJournal::class);
        foreach (['deposit', 'withdrawal'] as $kind) {
            [$fields, $draft, $command] = $this->draft($owner, $bearer, $asset, $kind);
            $first = $journal->confirmCapture($owner, $bearer, $command);
            $again = $journal->confirmCapture($owner, $bearer, $command);
            self::assertFalse($first->replayed);
            self::assertTrue($again->replayed);
            self::assertSame($first->postingId, $again->postingId);
            self::assertSame($draft['draft_id'], $first->draftId);
            self::assertSame(1, $first->revision);
            $key = 'capture.v1:'.hash('sha256', json_encode(
                [1, 'capture_posting_operation', (int) $owner->id, $draft['draft_id']], JSON_THROW_ON_ERROR));
            $candidateDigest = hash('sha256', json_encode([1, 'capture_posting_candidate', (int) $owner->id,
                $draft['draft_id'], 1, $fields->fields()], JSON_THROW_ON_ERROR));
            $manualDigest = hash('sha256', json_encode([1, $kind, $asset->id, null, '23', 'EUR', 2,
                '2025-02-02', null], JSON_THROW_ON_ERROR));
            $journalDigest = hash('sha256', json_encode([1, 'capture_confirmation_journal', (int) $owner->id,
                $draft['draft_id'], 1, $draft['payload_digest'], $candidateDigest, $manualDigest], JSON_THROW_ON_ERROR));
            $this->assertDatabaseHas('capture_confirmation_receipts', [
                'user_id' => $owner->id, 'draft_id' => $draft['draft_id'], 'posting_id' => $first->postingId,
                'draft_digest' => $draft['payload_digest'], 'candidate_digest' => $candidateDigest,
                'journal_digest' => $journalDigest, 'operation_key' => $key,
            ]);
            $this->assertDatabaseHas('ledger_postings', [
                'id' => $first->postingId, 'user_id' => $owner->id, 'asset_id' => $asset->id,
                'operation_key' => $key, 'payload_digest' => $journalDigest, 'kind' => $kind,
                'delta_minor' => $kind === 'deposit' ? 23 : -23, 'provenance' => 'manual_declared',
            ]);
            self::assertSame($kind === 'deposit' ? 94 : 71, $journal->balance($owner, $asset->id)->minor);
            // Exercise the actual deferred constraint in RefreshDatabase's outer transaction.
            DB::statement('SET CONSTRAINTS ledger_capture_receipt_required IMMEDIATE');
            DB::statement('SET CONSTRAINTS ledger_capture_receipt_required DEFERRED');
        }
        $this->assertDatabaseCount('capture_confirmation_receipts', 2);
        $this->assertDatabaseCount('ledger_postings', 3);
        $this->assertDatabaseCount('ledger_posting_sources', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_confirmation_and_replay_require_current_review_consent_and_exact_revision(): void
    {
        [$owner, $bearer, $asset] = $this->fixture();
        [$fields, $draft, $command] = $this->draft($owner, $bearer, $asset, review: false);
        $journal = app(LedgerJournal::class);
        $review = app(CaptureDraftReview::class);
        $this->deny(fn () => $journal->confirmCapture($owner, $bearer, $command));
        $review->review($owner, $bearer, $command->draftId, 1, $draft['payload_digest'], true);
        $this->deny(fn () => $journal->confirmCapture($owner, $bearer,
            new CaptureConfirmationCommand($command->draftId, 1, str_repeat('a', 64), true)));
        $first = $journal->confirmCapture($owner, $bearer, $command);
        $review->revokeConsent($owner, $bearer, $command->draftId, 1, $draft['payload_digest']);
        $this->deny(fn () => $journal->confirmCapture($owner, $bearer, $command));
        $next = app(CaptureDraftRegistry::class)->revise($owner, $command->draftId, 1, $fields, true);
        $review->review($owner, $bearer, $command->draftId, 2, $next['payload_digest'], true);
        $this->deny(fn () => $journal->confirmCapture($owner, $bearer, $command));
        $this->deny(fn () => $journal->confirmCapture($owner, $bearer,
            new CaptureConfirmationCommand($command->draftId, 2, $next['payload_digest'], true)));
        $this->assertDatabaseCount('capture_confirmation_receipts', 1);
        $this->assertDatabaseHas('capture_confirmation_receipts', ['draft_id' => $command->draftId, 'revision' => 1, 'posting_id' => $first->postingId]);
        $this->assertDatabaseCount('ledger_postings', 2);
        self::assertSame(94, $journal->balance($owner, $asset->id)->minor);
    }

    public function test_foreign_draft_account_and_non_boolean_confirmation_are_denied(): void
    {
        [$owner, $bearer, $asset] = $this->fixture();
        [$other, $otherBearer, $foreign] = $this->fixture();
        [, $draft, $command] = $this->draft($owner, $bearer, $asset);
        [, , $foreignAccount] = $this->draft($owner, $bearer, $foreign);
        $journal = app(LedgerJournal::class);
        $this->deny(fn () => $journal->confirmCapture($other, $otherBearer, $command));
        $this->deny(fn () => $journal->confirmCapture($owner, $bearer, $foreignAccount));
        foreach ([false, 'true', 1, null] as $invalid) {
            try {
                new CaptureConfirmationCommand($draft['draft_id'], 1, $draft['payload_digest'], $invalid);
                self::fail('Non-boolean confirmation accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertTrue(true);
            }
        }
        $this->assertDatabaseCount('capture_confirmation_receipts', 0);
        $this->assertDatabaseCount('ledger_postings', 2);
    }

    public function test_receipt_insert_failure_rolls_back_posting_and_allows_fresh_retry(): void
    {
        [$owner, $bearer, $asset] = $this->fixture();
        [, , $command] = $this->draft($owner, $bearer, $asset);
        $journal = app(LedgerJournal::class);
        // Synthetic isolated transactional fault injection, no production guard disabled.
        $this->assertSame('testing', app()->environment());
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION synthetic_reject_capture_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Synthetic receipt failure' USING ERRCODE = '23514';
            END;
            $$;
            CREATE TRIGGER synthetic_capture_receipt_failure BEFORE INSERT ON capture_confirmation_receipts
                FOR EACH ROW EXECUTE FUNCTION synthetic_reject_capture_receipt();
            SQL);
        try {
            $journal->confirmCapture($owner, $bearer, $command);
            self::fail('Posting committed without receipt.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
            self::assertStringContainsString('Synthetic receipt failure', $error->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER synthetic_capture_receipt_failure ON capture_confirmation_receipts; DROP FUNCTION synthetic_reject_capture_receipt();');
        }
        $this->assertDatabaseCount('capture_confirmation_receipts', 0);
        $this->assertDatabaseCount('ledger_postings', 1);
        self::assertSame(71, $journal->balance($owner, $asset->id)->minor);
        $receipt = $journal->confirmCapture($owner, $bearer, $command);
        self::assertFalse($receipt->replayed);
        $this->assertDatabaseCount('capture_confirmation_receipts', 1);
        $this->assertDatabaseCount('ledger_postings', 2);
        self::assertSame(94, $journal->balance($owner, $asset->id)->minor);
    }
}
