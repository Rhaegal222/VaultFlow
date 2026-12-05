<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Test-only, per-scenario database lease. The root test database is never
 * migrated, truncated or dropped here. No privilege changes or force cleanup.
 */
final class SyntheticPostgresDatabase
{
    private const ROOT = 'vaultflow_test';
    private const ADMIN = 'p6_int01_database_admin';

    public static function isScenarioName(mixed $name): bool
    {
        return is_string($name) && preg_match('/\Avaultflow_test_int01_[0-9a-f]{24}\z/D', $name) === 1;
    }

    /** The worker's explicit target must agree with the configured database. */
    public static function workerDatabase(): ?string
    {
        $name = getenv('VAULTFLOW_TEST_SCENARIO_DATABASE');
        if (!app()->environment('testing') || config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.url')
            || !self::isScenarioName($name)
            || config('database.connections.pgsql.database') !== $name) {
            return null;
        }
        return $name;
    }

    public static function current(): string
    {
        $name = config('database.connections.pgsql.database');
        if (!self::isScenarioName($name) || !app()->environment('testing')
            || DB::selectOne('SELECT current_database() AS name')->name !== $name) {
            throw new RuntimeException('Unexpected synthetic scenario database.');
        }
        return $name;
    }

    public static function run(Closure $scenario): void
    {
        $connections = config('database.connections');
        $original = $connections['pgsql'];
        if (!app()->environment('testing') || DB::getDefaultConnection() !== 'pgsql'
            || ($original['database'] ?? null) !== self::ROOT || !empty($original['url'])
            || ($original['search_path'] ?? null) !== 'public'
            || !empty($original['read']) || !empty($original['write'])
            || isset($connections[self::ADMIN]) || DB::transactionLevel() !== 0
            || DB::connection()->getPdo()->inTransaction()
            || DB::selectOne('SELECT current_database() AS name')->name !== self::ROOT) {
            throw new RuntimeException('Synthetic database lease requires the isolated root test database.');
        }
        $name = 'vaultflow_test_int01_'.bin2hex(random_bytes(12));
        $quoted = '"'.$name.'"';
        $created = false;
        $oid = null;
        config(['database.connections.'.self::ADMIN => $original]);
        $admin = DB::connection(self::ADMIN);
        try {
            $identitySql = "SELECT current_database() AS db, current_user AS role, inet_server_addr()::text AS address, inet_server_port() AS port, pg_postmaster_start_time()::text AS started, current_setting('server_version_num') AS version";
            $root = $admin->selectOne($identitySql);
            $privilege = $admin->selectOne('SELECT (rolcreatedb OR rolsuper) AS permitted FROM pg_roles WHERE rolname = current_user');
            if ($root->db !== self::ROOT || $root->role !== ($original['username'] ?? null)
                || (int) $root->version < 170000 || (int) $root->version >= 180000
                || !in_array($privilege?->permitted, [true, 1, '1', 't'], true)
                || $admin->getPdo()->inTransaction()) {
                throw new RuntimeException('Synthetic database provisioning is not permitted.');
            }
            // CREATE has no adoption path; cleanup is permitted only after success.
            $admin->statement('CREATE DATABASE '.$quoted.' TEMPLATE template0');
            $created = true;
            $oid = $admin->selectOne('SELECT oid::text AS oid FROM pg_database WHERE datname = ? AND datdba = (SELECT oid FROM pg_roles WHERE rolname = current_user)', [$name])?->oid;
            if ($oid === null) {
                throw new RuntimeException('Synthetic database ownership not established.');
            }
            DB::purge('pgsql');
            config(['database.connections.pgsql.database' => $name]);
            $target = DB::selectOne($identitySql);
            $actualOid = DB::selectOne('SELECT oid::text AS oid FROM pg_database WHERE datname = current_database()')->oid;
            if ($target->db !== $name || $actualOid !== $oid || $target->role !== $root->role
                || $target->address !== $root->address || $target->port !== $root->port
                || $target->started !== $root->started || $target->version !== $root->version) {
                throw new RuntimeException('Synthetic database server identity mismatch.');
            }
            $scenario();
        } finally {
            try {
                // All scenario-owned Laravel connections, including named peers.
                foreach (DB::getConnections() as $key => $connection) {
                    if ($key !== self::ADMIN && $connection->getDatabaseName() === $name) {
                        DB::purge($key);
                    }
                }
                DB::purge('pgsql');
                DB::setDefaultConnection('pgsql');
                if ($created) {
                    $actual = $admin->selectOne('SELECT oid::text AS oid FROM pg_database WHERE datname = ? AND datdba = (SELECT oid FROM pg_roles WHERE rolname = current_user)', [$name])?->oid;
                    if ($oid === null || $actual !== $oid || !self::isScenarioName($name)) {
                        throw new RuntimeException('Synthetic database ownership uncertain; retained.');
                    }
                    $deadline = hrtime(true) + 5_000_000_000;
                    do {
                        $admin->selectOne('SELECT pg_stat_clear_snapshot()');
                        $active = (int) $admin->selectOne('SELECT count(*) AS n FROM pg_stat_activity WHERE datid = CAST(? AS oid)', [$oid])->n;
                        if ($active === 0) {
                            break;
                        }
                        usleep(20_000);
                    } while (hrtime(true) < $deadline);
                    if ($active !== 0) {
                        throw new RuntimeException('Synthetic database sessions remain; retained.');
                    }
                    // No FORCE, termination, schema adoption or shared table mutation.
                    $admin->statement('DROP DATABASE '.$quoted);
                }
            } finally {
                DB::purge(self::ADMIN);
                config(['database.connections' => $connections]);
                DB::setDefaultConnection('pgsql');
            }
        }
    }
}
