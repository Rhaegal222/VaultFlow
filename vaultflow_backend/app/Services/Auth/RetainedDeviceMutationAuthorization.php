<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Data\Auth\CurrentDeviceSession;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

/**
 * Unbound internal candidate. The caller owns the outer transaction and the
 * domain authorization; this is not a standalone financial permission.
 */
final readonly class RetainedDeviceMutationAuthorization
{
    public function __construct(private CurrentDeviceSessionVerifier $verifier) {}

    /**
     * Call at the outer transaction level after required document locks and
     * before sorted account locks. Call again immediately before the mutation
     * (or replay result) to recheck expiry and the same authenticated context.
     * Never persist or reuse the returned request context as authorization.
     */
    public function authorize(User $owner, #[\SensitiveParameter] string $bearer): CurrentDeviceSession
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 1
            || ! $db->getPdo()->inTransaction() || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db
            || (new PersonalAccessToken())->getConnection() !== $db
            || $db->selectOne('SHOW transaction_isolation')->transaction_isolation !== 'read committed') {
            throw new LogicException('Mutation authorization requires the owning outer PostgreSQL transaction.');
        }

        // All supported session mutations acquire this owner lock first.
        if (User::query()->whereKey($owner->getKey())->lockForUpdate()->first(['id']) === null) {
            $this->deny();
        }
        // Derive the exact family/credential from the existing strict verifier,
        // never from a client-supplied actor or a previously returned DTO.
        $before = $this->verifier->verify($owner, $bearer, 'access');
        $family = $db->table('device_sessions')->where('id', $before->sessionId)
            ->where('user_id', $before->ownerId)->lockForUpdate()->first(['id']);
        if ($family === null) {
            $this->deny();
        }
        $token = $owner->tokens()->whereKey($before->credentialId)->lockForUpdate()->first(['id']);
        if ($token === null) {
            $this->deny();
        }

        // The immutable credential link is protected by its family/token
        // foreign keys and transition guards. Re-read all strict predicates
        // after acquiring the retained locks; never rely on the first read.
        $after = $this->verifier->verify($owner, $bearer, 'access');
        if ($before->ownerId !== $after->ownerId || $before->sessionId !== $after->sessionId
            || $before->credentialId !== $after->credentialId || $before->generation !== $after->generation) {
            $this->deny();
        }

        return $after;
    }

    private function deny(): never
    {
        throw new AuthenticationException(__('auth.token_invalid'));
    }
}
