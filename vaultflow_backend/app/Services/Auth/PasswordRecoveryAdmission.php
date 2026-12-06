<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Shared PostgreSQL admission, not a local cache or password proof authority.
 * Conservative initial single-service budgets, reviewed before release.
 */
final class PasswordRecoveryAdmission
{
    private const TABLE = 'password_recovery_rate_buckets';
    private const GLOBAL = 'global';
    private const GLOBAL_LIMIT = 60;
    private const ORIGIN_LIMIT = 10;
    private const WINDOW = 60;
    private const RESET_LIMIT = 5;
    private const RESET_WINDOW = 300;

    public function admit(string $action, mixed $email, ?string $ip): bool
    {
        $db = DB::connection();
        $key = config('app.key');
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 0
            || $db->getPdo()->inTransaction() || $db->getReadPdo() !== $db->getPdo()
            || !is_string($key) || $key === ''
            || !in_array($action, ['forgot', 'reset'], true) || $ip === null
            || ($packed = @inet_pton($ip)) === false
            || !empty(config('database.connections.'.$db->getName().'.read'))
            || !empty(config('database.connections.'.$db->getName().'.write'))) {
            throw new RuntimeException('Recovery admission unavailable.');
        }

        // Treat IPv4-mapped IPv6 as IPv4; aggregate native IPv6 by /64.
        if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10)."\xff\xff") {
            $packed = substr($packed, 12);
        }
        $origin = bin2hex(strlen($packed) === 16 ? substr($packed, 0, 8) : $packed);
        $account = is_string($email) && strlen($email) <= 255 ? mb_strtolower(trim($email), 'UTF-8') : '';
        $originBucket = hash_hmac('sha256', 'recovery:origin:'.$origin, $key);
        $accountBucket = hash_hmac('sha256', 'recovery:'.$action.':account:'.$account, $key);

        return $db->transaction(function () use ($db, $originBucket, $accountBucket, $action): bool {
            // Contention or an unavailable shared store must not wait indefinitely.
            $db->statement("SET LOCAL lock_timeout = '2s'");
            $db->statement("SET LOCAL statement_timeout = '3s'");
            // Fixed global lock order on a permanent sentinel row. No broker or
            // expensive password work while the admission transaction is held.
            $db->table(self::TABLE)->insertOrIgnore(['bucket' => self::GLOBAL, 'attempts' => 0, 'expires_at' => 0]);
            $global = $db->table(self::TABLE)->where('bucket', self::GLOBAL)->lockForUpdate()->first();
            if ($global === null) {
                throw new RuntimeException('Recovery admission unavailable.');
            }
            $now = (int) $db->selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            if (!$this->consume($db, self::GLOBAL, $now, self::GLOBAL_LIMIT, self::WINDOW)) {
                return false;
            }
            // Global quota bounds new bucket cardinality; expired HMAC keys are
            // removed on the next admitted global request, never used as identity.
            $db->table(self::TABLE)->where('bucket', '<>', self::GLOBAL)->where('expires_at', '<=', $now)->delete();
            if (!$this->consume($db, $originBucket, $now, self::ORIGIN_LIMIT, self::WINDOW)) {
                return false;
            }
            return $this->consume($db, $accountBucket, $now,
                $action === 'forgot' ? 1 : self::RESET_LIMIT,
                $action === 'forgot' ? self::WINDOW : self::RESET_WINDOW);
        }, 1);
    }

    /** Physical retention is bounded by the scheduler in addition to logical expiry. */
    public function pruneExpired(): int
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Recovery admission unavailable.');
        }
        return $db->transaction(function () use ($db): int {
            $db->statement("SET LOCAL lock_timeout = '2s'");
            $db->statement("SET LOCAL statement_timeout = '3s'");
            if ($db->table(self::TABLE)->where('bucket', self::GLOBAL)->lockForUpdate()->first() === null) {
                return 0;
            }
            $now = (int) $db->selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            return $db->table(self::TABLE)->where('bucket', '<>', self::GLOBAL)
                ->where('expires_at', '<=', $now)->delete();
        }, 1);
    }

    private function consume(Connection $db, string $bucket, int $now, int $limit, int $window): bool
    {
        $row = $db->table(self::TABLE)->where('bucket', $bucket)->first();
        if ($row !== null && (int) $row->expires_at > $now) {
            if ((int) $row->attempts >= $limit) {
                return false;
            }
            $db->table(self::TABLE)->where('bucket', $bucket)->increment('attempts');
            return true;
        }
        $db->table(self::TABLE)->updateOrInsert(['bucket' => $bucket],
            ['attempts' => 1, 'expires_at' => $now + $window]);
        return true;
    }
}
