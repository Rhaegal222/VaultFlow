<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\SyntheticPostgresDatabase;
use Tests\TestCase;

final class LegacyImportApiTest extends TestCase
{
    private const PATH = '/api/v1/transactions/import';

    private function isolated(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(function () use ($scenario): void {
            self::assertSame(SyntheticPostgresDatabase::current(),
                \Illuminate\Support\Facades\DB::selectOne('SELECT current_database() AS name')->name);
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            $scenario();
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
        });
    }

    private function authenticate(User $owner, array $abilities = ['*']): void
    {
        $this->withToken($owner->createToken('Synthetic legacy access', $abilities, now()->addHour())->plainTextToken);
    }

    private function importRequest(array $payload): TestResponse
    {
        // A fresh Sanctum guard for each actual bearer-authenticated request.
        app('auth')->forgetGuards();
        return $this->postJson(self::PATH, $payload);
    }

    private function payload(User $owner, ?string $key = null): array
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic import account', 'type' => 'LIQUIDITY']);
        $row = ['date' => '2048-05-01', 'amount' => 43, 'currency' => 'EUR', 'type' => 'INCOME',
            'description' => 'Synthetic import', 'to_asset_id' => $asset->id];
        return ['operation_id' => $key ?? (string) Str::uuid(), 'transactions' => [$row, $row]];
    }

    private function assertPrivate(TestResponse $response): void
    {
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function test_keyed_import_replays_order_and_rejects_changed_payload(): void
    {
        $this->isolated(function (): void {
            $owner = User::factory()->create();
            $this->authenticate($owner);
            $payload = $this->payload($owner);
            $first = $this->importRequest($payload)->assertCreated()->assertJsonPath('data.replayed', false);
            $this->assertPrivate($first);
            $again = $this->importRequest($payload)->assertOk()->assertJsonPath('data.replayed', true);
            $this->assertPrivate($again);
            $ids = array_column($first->json('data.transactions'), 'id');
            $this->assertCount(2, array_unique($ids));
            $this->assertSame($ids, array_column($again->json('data.transactions'), 'id'));
            $this->assertSame($first->json('data.matched_count'), $again->json('data.matched_count'));
            $first->assertJsonPath('data.transactions.0.legacy_cash_flow_state', 'external_candidate');
            $again->assertJsonPath('data.transactions.0.legacy_cash_flow_state', 'external_candidate');
            // A subsequent historical inbound reference changes the current read state,
            // never the original command receipt or its historical matched_count.
            \App\Models\Transaction::create(['user_id' => $owner->id, 'date' => '2048-05-02',
                'type' => 'TRANSFER', 'amount' => '11.00', 'description' => 'Synthetic inbound evidence',
                'matched_transfer_id' => $ids[0]]);
            $current = $this->importRequest($payload)->assertOk()
                ->assertJsonPath('data.transactions.0.legacy_cash_flow_state', 'unresolved_transfer')
                ->assertJsonPath('data.transactions.1.legacy_cash_flow_state', 'external_candidate');
            $this->assertSame($ids, array_column($current->json('data.transactions'), 'id'));
            $this->assertSame($first->json('data.matched_count'), $current->json('data.matched_count'));
            $payload['transactions'][0]['description'] = 'Synthetic changed import';
            $this->assertPrivate($this->importRequest($payload)->assertUnprocessable());
            $this->assertDatabaseCount('transactions', 3);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 1);
        });
    }

    public function test_operation_id_is_owner_scoped_and_foreign_accounts_are_rejected(): void
    {
        $this->isolated(function (): void {
            $owner = User::factory()->create();
            $other = User::factory()->create();
            $payload = $this->payload($owner);
            $this->authenticate($owner);
            $first = $this->importRequest($payload)->assertCreated();
            $this->authenticate($other);
            $this->assertPrivate($this->importRequest($payload)->assertUnprocessable());
            $otherPayload = $this->payload($other, $payload['operation_id']);
            $second = $this->importRequest($otherPayload)->assertCreated()->assertJsonPath('data.replayed', false);
            $this->assertNotSame($first->json('data.transactions.0.id'), $second->json('data.transactions.0.id'));
            $this->assertDatabaseCount('transactions', 4);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 2);
        });
    }

    public function test_anonymous_and_limited_tokens_cannot_create_receipts(): void
    {
        $this->isolated(function (): void {
            $owner = User::factory()->create();
            $payload = $this->payload($owner);
            $this->assertPrivate($this->importRequest($payload)->assertUnauthorized());
            $this->authenticate($owner, ['issue-access-token']);
            $this->assertPrivate($this->importRequest($payload)->assertForbidden());
            $this->assertDatabaseCount('transactions', 0);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 0);
        });
    }

    public function test_recovered_credential_cannot_complete_previously_admitted_fresh_import(): void
    {
        $this->isolated(fn () => $this->assertRecoveryDeniesAlreadyAdmittedImport(false));
    }

    public function test_recovered_credential_cannot_complete_previously_admitted_replay(): void
    {
        $this->isolated(fn () => $this->assertRecoveryDeniesAlreadyAdmittedImport(true));
    }

    public function test_bound_family_and_legacy_can_import_and_replay_with_real_credentials(): void
    {
        $this->isolated(function (): void {
            $owner = User::factory()->create();
            $pair = app(\App\Services\Auth\DeviceSessionService::class)->issue($owner, 'Synthetic family');
            $payload = $this->payload($owner);
            $this->withToken($pair['access_token']);
            $first = $this->importRequest($payload)->assertCreated()->assertJsonPath('data.replayed', false);
            $this->importRequest($payload)->assertOk()->assertJsonPath('data.replayed', true);
            $this->authenticate($owner);
            $again = $this->importRequest($payload)->assertOk()->assertJsonPath('data.replayed', true);
            self::assertSame(array_column($first->json('data.transactions'), 'id'),
                array_column($again->json('data.transactions'), 'id'));
            $this->assertDatabaseCount('transactions', 2);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 1);
            $this->assertDatabaseCount('ledger_postings', 0);
        });
    }

    private function assertRecoveryDeniesAlreadyAdmittedImport(bool $replay): void
    {
        $owner = User::factory()->create(['password' => 'Synthetic-old-2026!']);
        $other = User::factory()->create();
        $token = $owner->createToken('Synthetic legacy access', ['*'], now()->addHour());
        $foreign = $other->createToken('Synthetic foreign access', ['*'], now()->addHour());
        $payload = $this->payload($owner);
        $this->withToken($token->plainTextToken);
        if ($replay) {
            $this->importRequest($payload)->assertCreated()->assertJsonPath('data.replayed', false);
        }
        $proof = \Illuminate\Support\Facades\Password::broker('users')->createToken($owner);
        $credentials = ['email' => $owner->email, 'token' => $proof,
            'password' => 'Synthetic-new-2026!', 'password_confirmation' => 'Synthetic-new-2026!'];
        $tables = ['transactions', 'legacy_transaction_import_receipts', 'ledger_postings',
            'ledger_posting_sources', 'salary_receipt_allocations'];
        $before = [];
        foreach ($tables as $table) {
            $before[$table] = \Illuminate\Support\Facades\DB::table($table)->count();
        }
        $barrier = new class($credentials) extends \App\Http\Middleware\EnsureTwoFactorVerified {
            public bool $crossed = false;
            public function __construct(private array $credentials) {}
            public function handle(\Illuminate\Http\Request $request, \Closure $next): \Symfony\Component\HttpFoundation\Response
            {
                return parent::handle($request, function ($request) use ($next) {
                    $this->crossed = true;
                    \PHPUnit\Framework\Assert::assertInstanceOf(
                        \Laravel\Sanctum\PersonalAccessToken::class, $request->user()->currentAccessToken());
                    \PHPUnit\Framework\Assert::assertSame(
                        \Illuminate\Support\Facades\Password::PASSWORD_RESET,
                        app(\App\Services\Auth\DeviceSessionService::class)->recoverPassword($this->credentials));
                    return $next($request);
                });
            }
        };
        $this->app->instance(\App\Http\Middleware\EnsureTwoFactorVerified::class, $barrier);
        $response = $this->importRequest($payload);
        self::assertTrue($barrier->crossed);
        self::assertNull(\Laravel\Sanctum\PersonalAccessToken::findToken($token->plainTextToken));
        self::assertNotNull(\Laravel\Sanctum\PersonalAccessToken::findToken($foreign->plainTextToken));
        foreach ($before as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $response->assertUnauthorized();
        $this->assertPrivate($response);
    }
}
