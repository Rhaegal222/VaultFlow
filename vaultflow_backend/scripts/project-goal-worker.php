<?php

declare(strict_types=1);

// Fixed internal CLI entrypoint. Only a trusted, qualified supervisor may invoke it.
// No HTTP exposure, interactive command, provider access, fallback or runtime activation.
ini_set('display_errors', '0');
$generic500 = "500\n".'{"success":false,"message":"Internal server error","errors":null}';
try {
    if (PHP_SAPI !== 'cli') {
        exit(1);
    }
    // FD3 is inherited from the admission owner; hold it for the whole worker.
    $slot = fopen('php://fd/3', 'r');
    if ($slot === false || ! flock($slot, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Missing projection admission.');
    }
    $raw = stream_get_contents(STDIN, 65537);
    if (! is_string($raw) || strlen($raw) > 65536) {
        throw new RuntimeException('Invalid worker request.');
    }
    $request = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
    if (! is_array($request) || array_keys($request) !== ['owner_id','goal_id','query']
        || ! is_int($request['owner_id']) || $request['owner_id'] < 1
        || ! is_string($request['goal_id']) || ! is_array($request['query'])
        || ! in_array(array_keys($request['query']), [['months'], ['months','target_direction']], true)) {
        throw new RuntimeException('Invalid worker request.');
    }

    require dirname(__DIR__).'/vendor/autoload.php';
    $app = require dirname(__DIR__).'/bootstrap/app.php';
    $environment = getenv('APP_ENV');
    if ($environment !== 'testing' || getenv('DB_CONNECTION') !== 'projection_worker_disabled') {
        throw new RuntimeException('Invalid worker environment.');
    }
    // Never load the HTTP application's .env or cached configuration containing its credentials.
    $app->loadEnvironmentFrom('.env.projection-worker');
    if ($app->configurationIsCached() || file_exists($app->environmentFilePath())
        || file_exists($app->environmentFilePath().'.'.$environment)) {
        throw new RuntimeException('Unexpected worker configuration file.');
    }
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (config('database.default') !== 'projection_worker_disabled') {
        throw new RuntimeException('Unexpected worker default connection.');
    }

    $positive = static function (mixed $value): ?int {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (! is_string($value) || ! preg_match('/\A[1-9][0-9]{0,18}\z/D', $value)) {
            return null;
        }
        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $parsed === false ? null : $parsed;
    };
    $settings = config('projection.worker', []);
    $generation = $positive($settings['generation'] ?? null);
    $ownerSlots = $positive($settings['owner_slots'] ?? null);
    $globalSlots = $positive($settings['global_slots'] ?? null);
    $database = $settings['database'] ?? [];
    $port = $positive($database['port'] ?? null);
    $valid = $generation !== null && $ownerSlots !== null && $globalSlots !== null
        && $globalSlots >= $ownerSlots && $globalSlots <= 256 && $port !== null && $port <= 65535
        && is_string($database['host'] ?? null) && $database['host'] !== ''
        && is_string($database['database'] ?? null) && $database['database'] !== ''
        && is_string($database['username'] ?? null) && $database['username'] !== ''
        && is_string($database['password'] ?? null)
        && $database['host'] === '127.0.0.1' && $database['sslmode'] === 'disable'
        && preg_match('/\Avaultflow_test_int01_[0-9a-f]{24}\z/D', $database['database']) === 1
        && $database['username'] === $database['database']
        && preg_match('/\A[1-9][0-9]{0,9}\z/D', (string) getenv('VAULTFLOW_PROJECTION_DB_OID')) === 1
        && preg_match('/\A[1-9][0-9]{0,9}\z/D', (string) getenv('VAULTFLOW_PROJECTION_DB_ROLE_OID')) === 1
        && preg_match('/\A[1-9][0-9]{0,9}\z/D', (string) getenv('VAULTFLOW_PROJECTION_DB_OWNER_OID')) === 1
        && preg_match('/\A[a-f0-9]{64}\z/D', (string) getenv('VAULTFLOW_PROJECTION_DB_SERVER_PIN')) === 1;
    if (! $valid) {
        $response = new \App\Responses\ErrorResponse('Projection temporarily unavailable.', 503);
    } else {
        $name = 'vaultflow_projection_worker';
        if (config('database.default') === $name || array_key_exists($name, config('database.connections', []))) {
            throw new RuntimeException('Projection connection collision.');
        }
        config(['database.connections.'.$name => [
            'driver'=>'pgsql', 'host'=>$database['host'], 'port'=>$port, 'database'=>$database['database'],
            'username'=>$database['username'], 'password'=>$database['password'],
            'sslmode'=>$database['sslmode'], 'charset'=>'utf8', 'prefix'=>'', 'search_path'=>'public',
            'options'=>[PDO::ATTR_PERSISTENT=>false, PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION],
        ]]);
        try {
            $db = \Illuminate\Support\Facades\DB::connection($name);
            // A lost connection must fail closed even if Laravel would normally retry.
            $db->setReconnector(static function (): never {
                throw new RuntimeException('Projection reconnection prohibited.');
            });
            $pdo = $db->getPdo();
            $readIdentity = static fn (): array|false => $pdo->query("SELECT pg_backend_pid() AS backend_pid, current_database() AS db, current_user AS role, current_schema() AS schema, current_setting('server_version_num') AS version,
                (SELECT oid::text FROM pg_database WHERE datname=current_database()) AS oid,
                (SELECT oid::text FROM pg_roles WHERE rolname=current_user) AS role_oid,
                (SELECT datdba::text FROM pg_database WHERE datname=current_database()) AS owner_oid,
                concat_ws('|',inet_server_addr()::text,inet_server_port()::text,extract(epoch from pg_postmaster_start_time())::text,current_setting('server_version_num')) AS server_identity,
                (SELECT CASE WHEN rolcanlogin AND NOT rolinherit AND NOT rolsuper AND NOT rolcreatedb AND NOT rolcreaterole AND NOT rolreplication AND NOT rolbypassrls AND rolconnlimit=1
                    AND NOT EXISTS(SELECT 1 FROM pg_auth_members WHERE member=pg_roles.oid OR roleid=pg_roles.oid)
                    THEN 1 ELSE 0 END FROM pg_roles WHERE rolname=current_user) AS restricted,
                CASE WHEN current_user=session_user THEN 1 ELSE 0 END AS direct_login,
                CASE WHEN current_setting('default_transaction_read_only')='on'
                    AND has_table_privilege(current_user,'public.financial_goals','SELECT')
                    AND has_table_privilege(current_user,'public.goal_scenarios','SELECT')
                    AND has_table_privilege(current_user,'public.vaultflow_projection_capacity','SELECT')
                    AND NOT has_table_privilege(current_user,'public.financial_goals','INSERT,UPDATE,DELETE,TRUNCATE')
                    AND NOT has_table_privilege(current_user,'public.goal_scenarios','INSERT,UPDATE,DELETE,TRUNCATE')
                    AND NOT has_table_privilege(current_user,'public.vaultflow_projection_capacity','INSERT,UPDATE,DELETE,TRUNCATE')
                    THEN 1 ELSE 0 END AS grants_ok")->fetch(PDO::FETCH_ASSOC);
            $identity = $readIdentity();
            if ($identity === false || (int) $identity['backend_pid'] < 1 || $identity['db'] !== $database['database']
                || $identity['role'] !== $database['username'] || $identity['schema'] !== 'public'
                || (string) $identity['oid'] !== getenv('VAULTFLOW_PROJECTION_DB_OID')
                || (string) $identity['role_oid'] !== getenv('VAULTFLOW_PROJECTION_DB_ROLE_OID')
                || (string) $identity['owner_oid'] !== getenv('VAULTFLOW_PROJECTION_DB_OWNER_OID')
                || $identity['owner_oid'] === $identity['role_oid']
                || (int) $identity['direct_login'] !== 1
                || !hash_equals((string)getenv('VAULTFLOW_PROJECTION_DB_SERVER_PIN'), hash('sha256',(string)$identity['server_identity']))
                || (int) $identity['restricted'] !== 1 || (int) $identity['grants_ok'] !== 1
                || (int) $identity['version'] < 170000 || (int) $identity['version'] >= 180000
                || $db->getPdo() !== $pdo || $db->getReadPdo() !== $pdo || $pdo->inTransaction()) {
                throw new RuntimeException('Unsupported or mismatched projection database session.');
            }
            try {
                $response = (new \App\Services\Infrastructure\AdmittedGoalProjection())->projectGenerationHttp(
                    $db, $request['owner_id'], $request['goal_id'], $generation, $ownerSlots, $globalSlots, $request['query']
                );
            } finally {
                // Check the exact original PDO, not a newly resolved connection.
                // Run even on domain exceptions, before any response or purge.
                if (\Illuminate\Support\Facades\DB::connection($name) !== $db
                    || $db->getRawPdo() !== $pdo
                    || ($db->getRawReadPdo() !== null && $db->getRawReadPdo() !== $pdo)
                    || $db->getPdo() !== $pdo || $db->getReadPdo() !== $pdo
                    || $db->transactionLevel() !== 0 || $pdo->inTransaction()
                    || $readIdentity() !== $identity) {
                    throw new RuntimeException('Projection physical session changed.');
                }
            }
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $response = new \App\Responses\ErrorResponse('Not found.', 404);
        } catch (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {
            $response = new \App\Responses\ErrorResponse('This action is unauthorized.', 403);
        } catch (\Illuminate\Validation\ValidationException $error) {
            $response = new \App\Responses\ErrorResponse('Invalid projection request.', 422, $error->errors());
        } finally {
            // Complete the private connection lifecycle before emitting any result.
            \Illuminate\Support\Facades\DB::purge($name);
            unset($pdo, $db);
        }
    }

    $body = $response->getContent();
    if (! is_string($body)) {
        throw new RuntimeException('Invalid projection response.');
    }
    fwrite(STDOUT, $response->getStatusCode()."\n".$body);
} catch (Throwable) {
    // Do not emit exception, request, credentials or partial success.
    fwrite(STDOUT, $generic500);
}
