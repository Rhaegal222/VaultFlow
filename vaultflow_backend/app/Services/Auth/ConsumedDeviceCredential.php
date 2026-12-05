<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Internal classification only: never authenticates, logs or exposes bearer evidence. */
final class ConsumedDeviceCredential
{
    public static function digest(#[\SensitiveParameter] string $sanctumDigest): string
    {
        return hash('sha256', "vaultflow-device-consumption-v1\0".$sanctumDigest);
    }

    /**
     * Only recognize an exact formerly issued bearer before its original expiry.
     * A false result means unrecognized, not authorization or proof of non-use.
     */
    public function recognizes(#[\SensitiveParameter] string $bearer): bool
    {
        if (strlen($bearer) > 512 || ! preg_match('/^([1-9][0-9]{0,18})\|([^|\s]+)$/D', $bearer, $parts)) {
            return false;
        }
        $id = filter_var($parts[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return false;
        }
        $row = DB::table('device_credential_consumptions')->where('token_id', $id)->first(['proof_digest', 'original_expires_at']);
        if ($row === null || CarbonImmutable::parse($row->original_expires_at) <= CarbonImmutable::now()) {
            return false;
        }

        return hash_equals($row->proof_digest, self::digest(hash('sha256', $parts[2])));
    }
}
