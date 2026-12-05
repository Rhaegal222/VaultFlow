<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

/**
 * Request-bound authorization for existing legacy financial commands.
 * It never confers domain ownership or posting authority.
 */
final readonly class RetainedFinancialCredential
{
    public function __construct(private RetainedDeviceMutationAuthorization $families) {}

    public function authorize(User $owner, #[\SensitiveParameter] string $bearer): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 1
            || !$db->getPdo()->inTransaction() || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db
            || (new PersonalAccessToken())->getConnection() !== $db
            || $db->selectOne('SHOW transaction_isolation')->transaction_isolation !== 'read committed') {
            throw new LogicException('Mutation authorization requires the owning outer PostgreSQL transaction.');
        }
        $current = $owner->currentAccessToken();
        if (!$current instanceof PersonalAccessToken || $bearer === '' || strlen($bearer) > 512
            || !$owner->exists || (int) $current->getKey() < 1) {
            $this->deny();
        }

        // Lock order: canonical owner, then family (if bound), then credential.
        // No legacy fallback on any failure of the strict family branch.
        if (User::query()->whereKey($owner->getKey())->lockForUpdate()->first(['id']) === null) {
            $this->deny();
        }
        $family = null;
        if ($db->table('device_session_credentials')->where('token_id', $current->getKey())->exists()) {
            $family = $this->families->authorize($owner, $bearer);
        }
        $fresh = $owner->tokens()->whereKey($current->getKey())->lockForUpdate()->first();
        if ($fresh === null || $fresh->abilities !== ['*']
            || $fresh->tokenable_type !== $owner->getMorphClass()
            || (string) $fresh->tokenable_id !== (string) $owner->getKey()
            || !hash_equals($fresh->token, $current->token)) {
            $this->deny();
        }

        // Preserve the actual legacy Sanctum token formats, including a raw
        // token without an ID, but never trust a client-supplied ID or stale model.
        $secret = $bearer;
        if (str_contains($bearer, '|')) {
            [$id, $secret] = explode('|', $bearer, 2);
            if ($id !== (string) $fresh->getKey() || $secret === '') {
                $this->deny();
            }
        }
        $applicationNow = CarbonImmutable::now();
        $databaseNow = CarbonImmutable::parse($db->selectOne('SELECT clock_timestamp() AS observed_at')->observed_at);
        // Retained import alone: deny divergent clocks and use the later
        // instant for expiry, so neither clock can extend a credential.
        // Two seconds is a proposed synthetic synchronization bound, not a
        // claim of production clock discipline.
        if (abs($applicationNow->getTimestamp() - $databaseNow->getTimestamp()) > 2) {
            $this->deny();
        }
        $now = $applicationNow->gt($databaseNow) ? $applicationNow : $databaseNow;
        if ($family !== null) {
            $state = $db->table('device_sessions')->where('id', $family->sessionId)
                ->where('user_id', $owner->getKey())->first(['issued_at', 'expires_at']);
            $earlier = $applicationNow->lt($databaseNow) ? $applicationNow : $databaseNow;
            if ($state === null || CarbonImmutable::parse($state->issued_at)->gt($earlier)
                || CarbonImmutable::parse($state->expires_at)->lte($now)) {
                $this->deny();
            }
        }
        $expiration = config('sanctum.expiration');
        if (!hash_equals($fresh->token, hash('sha256', $secret))
            || ($fresh->expires_at !== null && $fresh->expires_at->lte($now))
            || ($expiration && ($fresh->created_at === null
                || $fresh->created_at->lte($now->subMinutes((int) $expiration))))) {
            $this->deny();
        }
    }

    private function deny(): never
    {
        throw new AuthenticationException(__('auth.token_invalid'));
    }
}
