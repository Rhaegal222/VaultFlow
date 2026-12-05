<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use PDO;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Test-only, per-scenario database lease. The root test database is never
 * migrated, truncated or dropped here. No privilege changes or force cleanup.
 */
final class SyntheticPostgresDatabase
{
    private const ROOT = 'vaultflow_test';
    private const ADMIN = 'p6_int01_database_admin';
    private const IDENTITY_SQL = "SELECT current_database() AS db, current_user AS role, inet_server_addr()::text AS address, inet_server_port() AS port, pg_postmaster_start_time()::text AS started, current_setting('server_version_num') AS version";
    private static ?array $leaseIdentity = null;
    private static ?string $leaseProof = null;
    private static array $workers = [];
    private static bool $cleanupConfirmed = true;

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
        $expected = getenv('VAULTFLOW_TEST_SCENARIO_IDENTITY');
        if (!is_string($expected) || preg_match('/\A[0-9a-f]{64}\z/D', $expected) !== 1) {
            return null;
        }
        $proof = getenv('VAULTFLOW_TEST_SCENARIO_PROOF');
        if (!is_string($proof) || preg_match('/\A[0-9a-f]{64}\z/D', $proof) !== 1) {
            return null;
        }
        try {
            $actual = self::identity();
            $marker = DB::selectOne("SELECT pg_catalog.shobj_description(d.oid, 'pg_database') AS marker
                FROM pg_catalog.pg_database d JOIN pg_catalog.pg_roles r ON r.oid = d.datdba
                WHERE d.datname = current_database() AND d.datname = ? AND r.rolname = current_user", [$name])?->marker;
            return $actual[0] === $name && hash_equals($expected, self::identityDigest($actual))
                && is_string($marker) && hash_equals('vaultflow-int01:'.hash('sha256', $proof), $marker) ? $name : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function identity(): array
    {
        $server = DB::selectOne(self::IDENTITY_SQL);
        $oid = DB::selectOne('SELECT oid::text AS oid FROM pg_database WHERE datname = current_database()')->oid;
        return [$server->db, $server->role, $server->address, $server->port, $server->started, $server->version, $oid];
    }

    private static function identityDigest(array $identity): string
    {
        // Synthetic server/database identity only, not a financial or user identifier.
        return hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
    }

    public static function workerEnvironment(): array
    {
        $name = self::current();
        return [
            'DB_DATABASE' => $name,
            'VAULTFLOW_TEST_SCENARIO_DATABASE' => $name,
            'VAULTFLOW_TEST_SCENARIO_IDENTITY' => self::identityDigest(self::$leaseIdentity),
            'VAULTFLOW_TEST_SCENARIO_PROOF' => self::$leaseProof,
        ];
    }

    public static function current(): string
    {
        $name = config('database.connections.pgsql.database');
        if (!self::isScenarioName($name) || !app()->environment('testing')
            || self::$leaseIdentity === null || self::$leaseProof === null || $name !== self::$leaseIdentity[0]
            || self::identity() !== self::$leaseIdentity) {
            throw new RuntimeException('Unexpected synthetic scenario database.');
        }
        return $name;
    }

    public static function trackWorker(Process $worker): void
    {
        if (self::$leaseIdentity === null) {
            throw new RuntimeException('No active synthetic database lease.');
        }
        self::$workers[] = $worker;
    }

    /** Preserve scenarios that require an explicit successful teardown witness. */
    public static function requireCleanupConfirmation(): void
    {
        self::current();
        self::$cleanupConfirmed = false;
    }

    public static function confirmCleanup(): void
    {
        self::current();
        self::$cleanupConfirmed = true;
    }

    /** Administrative SQL never goes through Laravel's reconnect/retry path. */
    private static function adminRow(PDO $pdo, string $sql, array $bindings = []): object
    {
        $statement = $pdo->prepare($sql);
        if ($statement === false || !$statement->execute($bindings)) {
            throw new RuntimeException('Synthetic administrative query failed.');
        }
        $row = $statement->fetch(PDO::FETCH_OBJ);
        if ($row === false) {
            return new \stdClass();
        }
        return $row;
    }

    private static function adminExec(PDO $pdo, string $sql): void
    {
        if ($pdo->exec($sql) === false) {
            throw new RuntimeException('Synthetic administrative DDL failed; no retry.');
        }
    }

    private static function assertAdminSession(\Illuminate\Database\Connection $admin, PDO $pdo, object $root, int $pid): void
    {
        if (DB::connection(self::ADMIN) !== $admin || $admin->getPdo() !== $pdo
            || $pdo->inTransaction()
            || (array) self::adminRow($pdo, self::IDENTITY_SQL) !== (array) $root
            || (int) self::adminRow($pdo, 'SELECT pg_backend_pid() AS pid')->pid !== $pid) {
            throw new RuntimeException('Synthetic administrative session changed; database retained.');
        }
    }

    public static function run(Closure $scenario): void
    {
        $connections = config('database.connections');
        $original = $connections['pgsql'];
        if (!app()->environment('testing') || DB::getDefaultConnection() !== 'pgsql'
            || ($original['database'] ?? null) !== self::ROOT || !empty($original['url'])
            || ($original['search_path'] ?? null) !== 'public'
            || !empty($original['read']) || !empty($original['write'])
            || self::$leaseIdentity !== null || isset($connections[self::ADMIN]) || DB::transactionLevel() !== 0
            || DB::connection()->getPdo()->inTransaction()
            || DB::selectOne('SELECT current_database() AS name')->name !== self::ROOT) {
            throw new RuntimeException('Synthetic database lease requires the isolated root test database.');
        }
        // Explicit runner opt-in is required; a database name is not authorization.
        $rootPin = json_encode([
            'host' => (string) ($original['host'] ?? ''),
            'port' => (string) ($original['port'] ?? ''),
            'database' => self::ROOT,
            'username' => (string) ($original['username'] ?? ''),
        ], JSON_THROW_ON_ERROR);
        if (getenv('VAULTFLOW_TEST_DATABASE_LEASE_ROOT') !== $rootPin) {
            throw new RuntimeException('Synthetic database lease root not explicitly authorized.');
        }
        $name = 'vaultflow_test_int01_'.bin2hex(random_bytes(12));
        $proof = bin2hex(random_bytes(32));
        $marker = 'vaultflow-int01:'.hash('sha256', $proof);
        $quoted = '"'.$name.'"';
        $created = false;
        $oid = null;
        config(['database.connections.'.self::ADMIN => $original]);
        try {
            $admin = DB::connection(self::ADMIN);
            $adminPdo = $admin->getPdo();
            $root = self::adminRow($adminPdo, self::IDENTITY_SQL);
            $adminPid = (int) self::adminRow($adminPdo, 'SELECT pg_backend_pid() AS pid')->pid;
            $rootConnection = DB::selectOne(self::IDENTITY_SQL);
            $privilege = self::adminRow($adminPdo, 'SELECT (rolcreatedb OR rolsuper) AS permitted FROM pg_roles WHERE rolname = current_user');
            if ((array) $root !== (array) $rootConnection || $root->db !== self::ROOT || $root->role !== ($original['username'] ?? null)
                || (int) $root->version < 170000 || (int) $root->version >= 180000
                || !in_array($privilege?->permitted, [true, 1, '1', 't'], true)
                || $adminPdo->inTransaction()) {
                throw new RuntimeException('Synthetic database provisioning is not permitted.');
            }
            // CREATE has no adoption path; cleanup is permitted only after success.
            self::assertAdminSession($admin, $adminPdo, $root, $adminPid);
            self::adminExec($adminPdo, 'CREATE DATABASE '.$quoted.' TEMPLATE template0');
            $created = true;
            $oid = (self::adminRow($adminPdo, 'SELECT oid::text AS oid FROM pg_database WHERE datname = ? AND datdba = (SELECT oid FROM pg_roles WHERE rolname = current_user)', [$name])->oid ?? null);
            if ($oid === null) {
                throw new RuntimeException('Synthetic database ownership not established.');
            }
            // The generated identifier and marker contain only fixed ASCII and hex.
            self::assertAdminSession($admin, $adminPdo, $root, $adminPid);
            self::adminExec($adminPdo, "COMMENT ON DATABASE ".$quoted." IS '".$marker."'");
            DB::purge('pgsql');
            config(['database.connections.pgsql.database' => $name]);
            $target = DB::selectOne(self::IDENTITY_SQL);
            $actualOid = DB::selectOne('SELECT oid::text AS oid FROM pg_database WHERE datname = current_database()')->oid;
            if ($target->db !== $name || $actualOid !== $oid || $target->role !== $root->role
                || $target->address !== $root->address || $target->port !== $root->port
                || $target->started !== $root->started || $target->version !== $root->version) {
                throw new RuntimeException('Synthetic database server identity mismatch.');
            }
            self::$leaseIdentity = self::identity();
            self::$leaseProof = $proof;
            self::$workers = [];
            self::$cleanupConfirmed = true;
            $scenario();
        } finally {
            $cleanupConfirmed = self::$cleanupConfirmed;
            $workers = self::$workers;
            self::$leaseIdentity = null;
            self::$leaseProof = null;
            self::$workers = [];
            self::$cleanupConfirmed = true;
            try {
                // Attempt every tracked stop even if one process fails.
                foreach ($workers as $worker) {
                    try {
                        if ($worker->isRunning()) {
                            $worker->stop(1);
                        }
                        if ($worker->isRunning()) {
                            $cleanupConfirmed = false;
                        }
                    } catch (Throwable) {
                        $cleanupConfirmed = false;
                    }
                }
                // All scenario-owned Laravel connections, including named peers.
                foreach (DB::getConnections() as $key => $connection) {
                    if ($key !== self::ADMIN && $connection->getDatabaseName() === $name) {
                        DB::purge($key);
                    }
                }
                DB::purge('pgsql');
                DB::setDefaultConnection('pgsql');
                if ($created) {
                    if (!$cleanupConfirmed) {
                        throw new RuntimeException('Synthetic scenario cleanup unconfirmed; database retained.');
                    }
                    self::assertAdminSession($admin, $adminPdo, $root, $adminPid);
                    $actual = (self::adminRow($adminPdo, 'SELECT oid::text AS oid FROM pg_database WHERE datname = ? AND datdba = (SELECT oid FROM pg_roles WHERE rolname = current_user)', [$name])->oid ?? null);
                    $observedMarker = self::adminRow($adminPdo, "SELECT pg_catalog.shobj_description(oid, 'pg_database') AS marker
                        FROM pg_catalog.pg_database WHERE datname = ?", [$name])->marker ?? null;
                    if ($oid === null || $actual !== $oid || !self::isScenarioName($name)
                        || !is_string($observedMarker) || !hash_equals($marker, $observedMarker)) {
                        throw new RuntimeException('Synthetic database ownership uncertain; retained.');
                    }
                    $deadline = hrtime(true) + 5_000_000_000;
                    do {
                        self::adminRow($adminPdo, 'SELECT pg_stat_clear_snapshot()');
                        $active = (int) self::adminRow($adminPdo, 'SELECT count(*) AS n FROM pg_stat_activity WHERE datid = CAST(? AS oid)', [$oid])->n;
                        if ($active === 0) {
                            break;
                        }
                        usleep(20_000);
                    } while (hrtime(true) < $deadline);
                    if ($active !== 0) {
                        throw new RuntimeException('Synthetic database sessions remain; retained.');
                    }
                    // No FORCE, termination, schema adoption or shared table mutation.
                    self::assertAdminSession($admin, $adminPdo, $root, $adminPid);
                    $owned = self::adminRow($adminPdo, "SELECT oid::text AS oid, pg_catalog.shobj_description(oid, 'pg_database') AS marker
                        FROM pg_catalog.pg_database WHERE datname = ? AND datdba = (SELECT oid FROM pg_roles WHERE rolname = current_user)", [$name]);
                    if (($owned->oid ?? null) !== $oid || !is_string($owned->marker ?? null) || !hash_equals($marker, $owned->marker)) {
                        throw new RuntimeException('Synthetic database ownership uncertain; retained.');
                    }
                    self::adminExec($adminPdo, 'DROP DATABASE '.$quoted);
                }
            } finally {
                DB::purge(self::ADMIN);
                config(['database.connections' => $connections]);
                DB::setDefaultConnection('pgsql');
            }
        }
    }
}
