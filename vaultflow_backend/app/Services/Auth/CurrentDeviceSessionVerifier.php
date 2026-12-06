<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Data\Auth\CurrentDeviceSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/** Strict opt-in family authorization; never falls back to a legacy or transient credential. */
final class CurrentDeviceSessionVerifier
{
    public function verify(?User $user, #[\SensitiveParameter] ?string $bearer, string $role): CurrentDeviceSession
    {
        if ($user === null || ! in_array($role, ['access', 'refresh'], true)
            || $bearer === null || strlen($bearer) > 512
            || ! preg_match('/^([1-9][0-9]{0,18})\|([^|\s]+)$/D', $bearer, $parts)) {
            $this->deny();
        }
        $current = $user->currentAccessToken();
        $id = filter_var($parts[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || ! $current instanceof PersonalAccessToken || (int) $current->getKey() !== $id) {
            $this->deny();
        }

        // One database statement gives a consistent committed snapshot of the current binding.
        // Mutation handlers must still reauthorize under their own transactional lock.
        $row = DB::table('device_session_credentials as c')
            ->join('device_sessions as s', 's.id', '=', 'c.session_id')
            ->join('personal_access_tokens as t', 't.id', '=', 'c.token_id')
            ->where('c.token_id', $id)->where('c.role', $role)
            ->where('s.user_id', $user->getKey())->where('c.user_id', $user->getKey())
            ->where('t.tokenable_id', $user->getKey())->where('t.tokenable_type', $user->getMorphClass())
            ->whereColumn('c.generation', 's.generation')
            ->whereColumn('c.tokenable_type', 't.tokenable_type')
            ->whereColumn('c.token_abilities', 't.abilities')
            ->whereNull('s.revoked_at')
            ->first(['s.id as session_id', 's.generation', 's.issued_at', 's.expires_at as family_expiry',
                't.expires_at as credential_expiry', 't.abilities', 't.token']);

        $now = CarbonImmutable::now();
        $ability = $role === 'access' ? '*' : 'issue-access-token';
        if ($row === null || $row->credential_expiry === null
            || CarbonImmutable::parse($row->issued_at) > $now
            || CarbonImmutable::parse($row->family_expiry) <= $now
            || CarbonImmutable::parse($row->credential_expiry) <= $now
            || CarbonImmutable::parse($row->credential_expiry) > CarbonImmutable::parse($row->family_expiry)
            || json_decode($row->abilities, true) !== [$ability]
            || ! hash_equals($row->token, hash('sha256', $parts[2]))) {
            $this->deny();
        }

        return new CurrentDeviceSession($row->session_id, (int) $user->getKey(), (int) $row->generation, $role, $id);
    }

    private function deny(): never
    {
        throw new AuthenticationException(__('auth.token_invalid'));
    }
}
