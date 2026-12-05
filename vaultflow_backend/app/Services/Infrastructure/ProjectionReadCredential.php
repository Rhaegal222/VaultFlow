<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use App\Models\User;
use App\Services\Auth\CurrentDeviceSessionVerifier;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Read admission at request time only. Neither a retained mutation guard nor
 * a promise to cancel already admitted in-flight reads after credential revocation.
 */
final readonly class ProjectionReadCredential
{
    public function __construct(private CurrentDeviceSessionVerifier $families) {}

    public function authorize(User $owner, #[\SensitiveParameter] ?string $bearer): void
    {
        $current = $owner->currentAccessToken();
        $db = DB::connection();
        if (!$current instanceof PersonalAccessToken || $bearer === null || $bearer === ''
            || strlen($bearer) > 512 || $db->getDriverName() !== 'pgsql'
            || $owner->getConnection() !== $db || $current->getConnection() !== $db
            || $owner->tokens()->getRelated()->getConnection() !== $db || (new PersonalAccessToken())->getConnection() !== $db
            || !empty(config('database.connections.'.$db->getName().'.read'))
            || !empty(config('database.connections.'.$db->getName().'.write'))) {
            $this->deny();
        }
        // Pin both actual PDO handles: config alone cannot detect an injected
        // read handle. The family verifier uses this same default connection.
        $pdo = $db->getPdo();
        if ($db->getReadPdo() !== $pdo) $this->deny();
        $pid = $pdo->query('SELECT pg_backend_pid()')->fetchColumn();
        // Classify a bound credential before the fresh token read. No legacy
        // fallback on a failed family verification.
        if ($db->table('device_session_credentials')->useWritePdo()->where('token_id',$current->getKey())->exists()) {
            $this->families->verify($owner,$bearer,'access');
        }
        $token = $owner->tokens()->useWritePdo()->whereKey($current->getKey())->first();
        if ($token === null || ! $token->can('*')
            || $token->tokenable_type !== $owner->getMorphClass()
            || (string)$token->tokenable_id !== (string)$owner->getKey()
            || !hash_equals($token->token,$current->token)) {
            $this->deny();
        }
        $secret = $bearer;
        if (str_contains($bearer,'|')) {
            [$id,$secret] = explode('|',$bearer,2);
            if ($id !== (string)$token->getKey() || $secret === '') $this->deny();
        }
        $now = now();
        $expiry = config('sanctum.expiration');
        if (!hash_equals($token->token,hash('sha256',$secret))
            || ($token->expires_at !== null && $token->expires_at->lte($now))
            || ($expiry && ($token->created_at === null || $token->created_at->lte($now->copy()->subMinutes((int)$expiry))))) {
            $this->deny();
        }
        if (DB::connection() !== $db || $db->getPdo() !== $pdo || $db->getReadPdo() !== $pdo
            || $pdo->query('SELECT pg_backend_pid()')->fetchColumn() !== $pid) {
            $this->deny();
        }
    }

    private function deny(): never
    {
        throw new AuthenticationException(__('auth.token_invalid'));
    }
}
