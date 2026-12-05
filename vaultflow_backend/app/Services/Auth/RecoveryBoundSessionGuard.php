<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Illuminate\Auth\SessionGuard;

/**
 * Existing browser session identity is valid only with a password-bound
 * snapshot. Never upgrade an old, unbound session by reading today's hash.
 * API authentication remains bearer-only; future browser mutations need
 * their own retained transactional authorization.
 */
final class RecoveryBoundSessionGuard extends SessionGuard
{
    // Retain the framework's existing cookie and login-key names.
    public function getName()
    {
        return 'login_'.$this->name.'_'.sha1(SessionGuard::class);
    }

    public function getRecallerName()
    {
        return 'remember_'.$this->name.'_'.sha1(SessionGuard::class);
    }

    public function user()
    {
        if ($this->loggedOut) {
            return null;
        }
        $hashKey = 'password_hash_'.$this->name;
        $id = $this->session->get($this->getName());
        if ($id !== null) {
            $fresh = $this->freshOwner($id);
            $snapshot = $this->session->get($hashKey);
            if ($fresh === null || !is_string($snapshot)
                || !hash_equals($this->hashPasswordForCookie($fresh->getAuthPassword()), $snapshot)
                || ($this->user !== null && !hash_equals($this->user->getAuthPassword(), $fresh->getAuthPassword()))) {
                return $this->rejectStaleSession($hashKey);
            }
            if ($this->user === null) {
                $this->user = $fresh;
                $this->fireAuthenticatedEvent($fresh);
            }
            return $this->user;
        }
        // A cached identity without a password-bound session is not browser
        // authentication. Do not repair it with current database credentials.
        if ($this->user !== null) {
            return $this->rejectStaleSession($hashKey);
        }
        $recaller = $this->recaller();
        if ($recaller === null) {
            return null;
        }
        $remembered = $this->userFromRecaller($recaller);
        if ($remembered === null) {
            return $this->rejectStaleSession($hashKey);
        }
        $fresh = $this->freshOwner($remembered->getAuthIdentifier());
        if ($fresh === null
            || !hash_equals($remembered->getAuthPassword(), $fresh->getAuthPassword())
            || !hash_equals((string) $remembered->getRememberToken(), (string) $fresh->getRememberToken())) {
            return $this->rejectStaleSession($hashKey);
        }
        $this->updateSession($fresh->getAuthIdentifier());
        $this->session->put($hashKey, $this->hashPasswordForCookie($remembered->getAuthPassword()));
        $this->user = $fresh;
        $this->fireLoginEvent($fresh, true);
        return $this->user;
    }

    /** Read the primary, not a possibly delayed authentication replica. */
    private function freshOwner(mixed $id): ?\App\Models\User
    {
        if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]{0,18}$/D', (string) $id)
            || config('auth.guards.web.provider') !== 'users'
            || config('auth.providers.users.model') !== \App\Models\User::class
            || config('auth.providers.users.driver') !== 'eloquent') {
            return null;
        }
        $db = \Illuminate\Support\Facades\DB::connection();
        if ($db->getDriverName() !== 'pgsql' || (new \App\Models\User())->getConnection() !== $db) {
            return null;
        }
        return \App\Models\User::query()->useWritePdo()->whereKey($id)->first();
    }

    private function rejectStaleSession(string $hashKey): null
    {
        // Do not call logout(): a stale request must not rotate the new
        // remember token. Clearing the identity is enough to deny access.
        $this->session->forget([$this->getName(), $hashKey]);
        $this->user = null;
        $this->loggedOut = true;
        return null;
    }
}
