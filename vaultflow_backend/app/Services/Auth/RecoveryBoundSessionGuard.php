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
            $fresh = $this->provider->retrieveById($id);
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
        $fresh = $this->provider->retrieveById($remembered->getAuthIdentifier());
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
