<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use PHPUnit\Framework\Assert;
use RuntimeException;
use Throwable;

/**
 * Test-only PG17 role, owned by a P6 disposable lease. HBA is installed
 * by the native job, not edited by this fixture. No shared DB ACL changes.
 */
final class ProjectionSyntheticRole
{
    private const SERVER = "concat_ws('|',inet_server_addr()::text,inet_server_port()::text,extract(epoch from pg_postmaster_start_time())::text,current_setting('server_version_num'))";
    private const NAMESPACE = '/^vaultflow_test_int01_[0-9a-f]{24}$';
    private const TABLES = 'public.financial_goals, public.goal_scenarios, public.vaultflow_projection_capacity';

    private ?string $roleOid = null;
    private readonly string $marker;
    private readonly string $password;
    private readonly string $serverPin;
    private readonly string $databaseOid;
    private readonly string $databaseMarker;
    private readonly string $adminPid;
    private readonly string $adminRoleOid;
    private readonly string $adminRole;
    private readonly PDO $pdo;

    private function __construct(private readonly string $lease, private readonly array $config)
    {
        if (getenv('VAULTFLOW_TEST_PROJECTION_HBA') !== 'sameuser-v1'
            || !SyntheticPostgresDatabase::isScenarioName($lease)
            || SyntheticPostgresDatabase::current() !== $lease
            || ($config['host'] ?? null) !== '127.0.0.1'
            || !preg_match('/\A[0-9]{1,5}\z/D',(string)($config['port'] ?? ''))
            || ($config['username'] ?? null) !== 'vaultflow_test') {
            throw new RuntimeException('Projection synthetic topology not authorized.');
        }
        $db = DB::connection();
        $this->pdo = $db->getPdo();
        $identity = $this->row("SELECT current_database() AS db,current_user AS role,pg_backend_pid()::text AS pid,
            (SELECT oid::text FROM pg_database WHERE datname=current_database()) AS db_oid,
            (SELECT oid::text FROM pg_roles WHERE rolname=current_user AND rolsuper) AS role_oid,
            ".self::SERVER." AS server");
        if ($identity['role_oid'] === null || $identity['db'] !== $lease || $identity['role'] !== $config['username']
            || $db->getReadPdo() !== $this->pdo || $this->pdo->inTransaction()) {
            throw new RuntimeException('Projection administrator identity invalid.');
        }
        $this->adminPid = $identity['pid'];
        $this->adminRoleOid = $identity['role_oid'];
        $this->adminRole = $identity['role'];
        $this->databaseOid = $identity['db_oid'];
        $this->databaseMarker = 'vaultflow-int01:'.hash('sha256',SyntheticPostgresDatabase::workerEnvironment()['VAULTFLOW_TEST_SCENARIO_PROOF']);
        $this->serverPin = hash('sha256',$identity['server']);
        $this->marker = 'vaultflow-b01:'.bin2hex(random_bytes(32));
        $this->password = bin2hex(random_bytes(24));
    }

    private function row(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) throw new RuntimeException('Projection identity missing.');
        return $row;
    }

    private function exec(string $sql): void
    {
        if ($this->pdo->exec($sql) === false) throw new RuntimeException('Projection administrative operation failed.');
    }

    private function assertAdmin(): void
    {
        if (SyntheticPostgresDatabase::current() !== $this->lease
            || DB::connection()->getPdo() !== $this->pdo || DB::connection()->getReadPdo() !== $this->pdo
            || $this->pdo->inTransaction()) {
            throw new RuntimeException('Projection administrative connection changed; retain lease.');
        }
        $actual = $this->row("SELECT current_database() AS db,current_user AS role,pg_backend_pid()::text AS pid,
            (SELECT oid::text FROM pg_database WHERE datname=current_database() AND datdba=(SELECT oid FROM pg_roles WHERE rolname=current_user)) AS db_oid,
            (SELECT shobj_description(oid,'pg_database') FROM pg_database WHERE datname=current_database()) AS db_marker,
            (SELECT oid::text FROM pg_roles WHERE rolname=current_user AND rolsuper) AS role_oid,
            ".self::SERVER." AS server");
        if ($actual['db'] !== $this->lease || $actual['role'] !== $this->adminRole
            || $actual['pid'] !== $this->adminPid || $actual['role_oid'] !== $this->adminRoleOid
            || $actual['db_oid'] !== $this->databaseOid || $actual['db_marker'] !== $this->databaseMarker
            || !hash_equals($this->serverPin,hash('sha256',$actual['server']))) {
            throw new RuntimeException('Projection administrative identity changed; retain lease.');
        }
    }

    private function assertHba(): void
    {
        $this->assertAdmin();
        $rows = $this->pdo->query("SELECT type,to_json(\"database\")::text AS databases,
            to_json(user_name)::text AS users,address,auth_method FROM pg_hba_file_rules
            WHERE rule_number IS NOT NULL ORDER BY rule_number LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        $expected = [];
        foreach ([['local','all',null,'reject'],['local','replication',null,'reject'],['host','replication','all','reject'],
            ['host','sameuser','all','scram-sha-256'],['host','all','all','reject']] as [$type,$database,$address,$method]) {
            $expected[] = ['type'=>$type,'databases'=>json_encode([$database],JSON_THROW_ON_ERROR),
                'users'=>json_encode([self::NAMESPACE],JSON_THROW_ON_ERROR),'address'=>$address,'auth_method'=>$method];
        }
        // PostgreSQL JSON may escape slashes differently: compare decoded arrays.
        foreach ($rows as &$row) {
            $row['databases'] = json_decode($row['databases'],true,8,JSON_THROW_ON_ERROR);
            $row['users'] = json_decode($row['users'],true,8,JSON_THROW_ON_ERROR);
        }
        unset($row);
        foreach ($expected as &$row) {
            $row['databases'] = json_decode($row['databases'],true,8,JSON_THROW_ON_ERROR);
            $row['users'] = json_decode($row['users'],true,8,JSON_THROW_ON_ERROR);
        }
        unset($row);
        Assert::assertSame($expected,$rows,'Projection HBA first-match policy changed.');
        Assert::assertSame('0',(string)$this->pdo->query('SELECT count(*) FROM pg_hba_file_rules WHERE error IS NOT NULL')->fetchColumn());
    }

    public static function create(string $lease, array $config): self
    {
        $guard = new self($lease,$config);
        $guard->assertHba();
        $role = '"'.$lease.'"';
        // Same name is intentional: HBA sameuser compares the database and
        // actual authenticated role, not just a common prefix.
        // Transactional creation: no adoption, no partial grant on rollback.
        $guard->pdo->beginTransaction();
        try {
            $guard->exec("SET LOCAL password_encryption='scram-sha-256'");
            $guard->exec("CREATE ROLE $role NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 1 PASSWORD '".$guard->password."'");
            $guard->roleOid = $guard->row('SELECT oid::text AS oid FROM pg_roles WHERE rolname=?',[$lease])['oid'];
            $guard->exec("COMMENT ON ROLE $role IS '".$guard->marker."'");
            $guard->exec("ALTER ROLE $role SET default_transaction_read_only TO on");
            // Only own lease ACL; never revoke privileges on root, template or peer.
            $guard->exec("REVOKE CONNECT, TEMPORARY ON DATABASE $role FROM PUBLIC");
            $guard->exec("GRANT CONNECT ON DATABASE $role TO $role");
            $guard->exec("GRANT USAGE ON SCHEMA public TO $role");
            $guard->exec("GRANT SELECT ON ".self::TABLES." TO $role");
            $guard->exec("ALTER ROLE $role LOGIN");
            $guard->pdo->commit();
        } catch (Throwable $error) {
            if ($guard->pdo->inTransaction()) $guard->pdo->rollBack();
            throw new RuntimeException('Projection role provisioning failed; no adoption or retry.',0,$error);
        }
        // No destructive cleanup on ambiguous ownership or commit.
        $guard->assertRole(true);
        $guard->assertDependencies();
        return $guard;
    }

    private function assertRole(bool $login): void
    {
        $this->assertAdmin();
        $actual = $this->row("SELECT oid::text AS oid,rolname,
            shobj_description(oid,'pg_authid') AS marker,
            CASE WHEN rolcanlogin THEN 1 ELSE 0 END AS login,
            CASE WHEN NOT rolinherit AND NOT rolsuper AND NOT rolcreatedb AND NOT rolcreaterole
              AND NOT rolreplication AND NOT rolbypassrls AND rolconnlimit=1
              AND NOT EXISTS(SELECT 1 FROM pg_auth_members WHERE member=pg_roles.oid OR roleid=pg_roles.oid)
              THEN 1 ELSE 0 END AS restricted FROM pg_roles WHERE oid::text=? AND rolname=?",[$this->roleOid,$this->lease]);
        if ($this->roleOid === null || $actual['oid'] !== $this->roleOid || $actual['rolname'] !== $this->lease
            || !is_string($actual['marker']) || !hash_equals($this->marker,$actual['marker'])
            || (int)$actual['login'] !== (int)$login || (int)$actual['restricted'] !== 1) {
            throw new RuntimeException('Projection role identity changed; retain lease.');
        }
    }

    private function assertDependencies(): void
    {
        $this->assertAdmin();
        $row = $this->row("SELECT count(*) AS n FROM pg_shdepend
            WHERE refclassid='pg_authid'::regclass AND refobjid::text=?
            AND NOT (deptype='a' AND (
                (dbid=0 AND classid='pg_database'::regclass AND objid::text=?)
                OR (dbid::text=? AND classid='pg_namespace'::regclass AND objid='public'::regnamespace)
                OR (dbid::text=? AND classid='pg_class'::regclass AND objid IN
                    ('public.financial_goals'::regclass,'public.goal_scenarios'::regclass,'public.vaultflow_projection_capacity'::regclass))
            ))",[$this->roleOid,$this->databaseOid,$this->databaseOid,$this->databaseOid]);
        Assert::assertSame('0',(string)$row['n'],'Projection role has unexpected shared dependencies.');
    }

    public function environment(): array
    {
        $this->assertRole(true);
        return [
            'VAULTFLOW_PROJECTION_DB_HOST'=>'127.0.0.1',
            'VAULTFLOW_PROJECTION_DB_PORT'=>(string)$this->config['port'],
            'VAULTFLOW_PROJECTION_DB_DATABASE'=>$this->lease,
            'VAULTFLOW_PROJECTION_DB_USERNAME'=>$this->lease,
            'VAULTFLOW_PROJECTION_DB_PASSWORD'=>$this->password,
            'VAULTFLOW_PROJECTION_DB_SSLMODE'=>'disable',
            'VAULTFLOW_PROJECTION_DB_OID'=>$this->databaseOid,
            'VAULTFLOW_PROJECTION_DB_ROLE_OID'=>$this->roleOid,
            'VAULTFLOW_PROJECTION_DB_OWNER_OID'=>$this->adminRoleOid,
            'VAULTFLOW_PROJECTION_DB_SERVER_PIN'=>$this->serverPin,
        ];
    }

    private function connect(string $database, bool $admin = false): PDO
    {
        if (!preg_match('/\A[a-z0-9_]{1,63}\z/D',$database)) throw new RuntimeException('Unexpected synthetic database name.');
        return new PDO('pgsql:host=127.0.0.1;port='.$this->config['port'].';dbname='.$database.';sslmode=disable;connect_timeout=3',
            $admin ? $this->adminRole : $this->lease,
            $admin ? (string)$this->config['password'] : $this->password,
            [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_PERSISTENT=>false]);
    }

    public function assertNoOtherDatabaseConnections(): void
    {
        $this->assertHba();
        $this->assertRole(true);
        $this->assertSessionsReleased();
        // Positive control, physically distinct from the provisioning PDO.
        $own = $this->connect($this->lease);
        try {
            $row = $own->query("SELECT current_database() AS db,current_user AS role,session_user AS login,
                (SELECT oid::text FROM pg_roles WHERE rolname=current_user) AS role_oid,
                (SELECT oid::text FROM pg_database WHERE datname=current_database()) AS db_oid,
                pg_backend_pid()::text AS pid,".self::SERVER." AS server")->fetch(PDO::FETCH_ASSOC);
            Assert::assertSame($this->lease,$row['db']);
            Assert::assertSame($this->lease,$row['role']);
            Assert::assertSame($this->lease,$row['login']);
            Assert::assertSame($this->roleOid,$row['role_oid']);
            Assert::assertSame($this->databaseOid,$row['db_oid']);
            Assert::assertNotSame($this->adminPid,$row['pid']);
            Assert::assertSame($this->serverPin,hash('sha256',$row['server']));
        } finally {
            unset($own);
        }
        $this->assertSessionsReleased();
        $root = $this->connect('vaultflow_test',true);
        try {
            Assert::assertSame('vaultflow_test',$root->query('SELECT current_database()')->fetchColumn());
            Assert::assertSame($this->serverPin,hash('sha256',$root->query('SELECT '.self::SERVER)->fetchColumn()));
        } finally {
            unset($root);
        }
        $names = $this->pdo->query('SELECT datname FROM pg_database WHERE datallowconn ORDER BY datname')->fetchAll(PDO::FETCH_COLUMN);
        Assert::assertContains('vaultflow_test',$names);
        Assert::assertContains('postgres',$names);
        Assert::assertContains($this->lease,$names);
        foreach ($names as $name) {
            if ($name === $this->lease) continue;
            $control = $this->connect($name,true);
            try {
                Assert::assertSame($name,$control->query('SELECT current_database()')->fetchColumn());
                Assert::assertSame($this->serverPin,hash('sha256',$control->query('SELECT '.self::SERVER)->fetchColumn()));
            } finally {
                unset($control);
            }
            try {
                $unexpected = $this->connect($name);
                unset($unexpected);
                Assert::fail('Cross-database projection login admitted.');
            } catch (PDOException $error) {
                // A wrong password, connection limit, nonexistent endpoint,
                // or SQL ACL denial is NOT the HBA isolation witness.
                Assert::assertTrue(str_contains($error->getMessage(),'pg_hba.conf rejects connection'),
                    'Expected explicit HBA rejection on independent connection.');
            }
        }
        $this->assertSessionsReleased();
    }

    public function withPublicCanaryDatabase(\Closure $scenario): void
    {
        $this->assertAdmin();
        $name = 'vaultflow_test_int01_'.bin2hex(random_bytes(12));
        $quoted = '"'.$name.'"';
        $marker = 'vaultflow-b01-peer:'.bin2hex(random_bytes(32));
        $this->exec("CREATE DATABASE $quoted TEMPLATE template0");
        $oid = $this->row('SELECT oid::text AS oid FROM pg_database WHERE datname=? AND datdba::text=?',[$name,$this->adminRoleOid])['oid'];
        $this->exec("COMMENT ON DATABASE $quoted IS '$marker'");
        try {
            $peer = $this->connect($name,true);
            try {
                Assert::assertSame($name,$peer->query('SELECT current_database()')->fetchColumn());
                Assert::assertSame($oid,$peer->query('SELECT oid::text FROM pg_database WHERE datname=current_database()')->fetchColumn());
                Assert::assertSame($this->serverPin,hash('sha256',$peer->query('SELECT '.self::SERVER)->fetchColumn()));
                $peer->exec('CREATE TABLE public.b01_canary (value integer NOT NULL)');
                $peer->exec('INSERT INTO public.b01_canary VALUES (17)');
                $peer->exec('GRANT SELECT ON public.b01_canary TO PUBLIC');
                $query = $peer->prepare("SELECT CASE WHEN has_database_privilege(CAST(? AS oid),current_database(),'CONNECT')
                    AND has_table_privilege(CAST(? AS oid),'public.b01_canary','SELECT') THEN 1 ELSE 0 END");
                $query->execute([$this->roleOid,$this->roleOid]);
                Assert::assertSame(1,(int)$query->fetchColumn(),'Canary must be PUBLIC-readable absent HBA.');
                Assert::assertSame(17,(int)$peer->query('SELECT value FROM public.b01_canary')->fetchColumn());
                unset($query);
            } finally {
                unset($peer);
            }
            $this->assertNoOtherDatabaseConnections();
            $scenario();
        } finally {
            $this->assertAdmin();
            $actual = $this->row("SELECT oid::text AS oid,datdba::text AS owner,shobj_description(oid,'pg_database') AS marker
                FROM pg_database WHERE datname=?",[$name]);
            Assert::assertSame($oid,$actual['oid']);
            Assert::assertSame($this->adminRoleOid,$actual['owner']);
            Assert::assertSame($marker,$actual['marker']);
            $deadline = hrtime(true)+5_000_000_000;
            do {
                $this->pdo->query('SELECT pg_stat_clear_snapshot()');
                $active = (int)$this->row('SELECT count(*) AS n FROM pg_stat_activity WHERE datid::text=?',[$oid])['n'];
                if ($active === 0) break;
                usleep(10000);
            } while (hrtime(true)<$deadline);
            Assert::assertSame(0,$active,'Peer database still occupied; retain it.');
            $this->exec("DROP DATABASE $quoted");
        }
    }

    public function assertSessionsReleased(): void
    {
        $this->assertAdmin();
        $deadline = hrtime(true)+5_000_000_000;
        do {
            $this->pdo->query('SELECT pg_stat_clear_snapshot()');
            $active = (int)$this->row('SELECT count(*) AS n FROM pg_stat_activity WHERE usesysid::text=? OR usename=?',
                [$this->roleOid,$this->lease])['n'];
            if ($active === 0) break;
            usleep(10000);
        } while (hrtime(true)<$deadline);
        Assert::assertSame(0,$active,'Projection database sessions were not released.');
    }

    public function destroy(): void
    {
        $this->assertRole(true);
        $this->assertDependencies();
        $this->assertSessionsReleased();
        $role = '"'.$this->lease.'"';
        // Freeze login before draining again. Never DROP OWNED, CASCADE,
        // pg_terminate_backend, or touch a shared/root ACL.
        $this->exec("ALTER ROLE $role NOLOGIN");
        $this->assertRole(false);
        $this->assertDependencies();
        $this->assertSessionsReleased();
        $this->pdo->beginTransaction();
        try {
            $this->exec("REVOKE SELECT ON ".self::TABLES." FROM $role");
            $this->exec("REVOKE USAGE ON SCHEMA public FROM $role");
            $this->exec("REVOKE CONNECT ON DATABASE $role FROM $role");
            $this->exec("DROP ROLE $role");
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw new RuntimeException('Projection role teardown failed; retain lease.',0,$error);
        }
        $this->assertAdmin();
        Assert::assertSame('0',(string)$this->row('SELECT count(*) AS n FROM pg_roles WHERE oid::text=? OR rolname=?',
            [$this->roleOid,$this->lease])['n']);
        $this->assertSessionsReleased();
    }
}
