<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Data\Transactions\TransactionData;
use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\PasswordRecoveryAdmission;
use App\Services\TransactionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\SyntheticPostgresDatabase;

try {
    $lease = SyntheticPostgresDatabase::workerDatabase();
    if ($lease === null || DB::selectOne('SELECT current_schema() AS name')->name !== 'public'
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
        exit(2);
    }
    config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
    DB::statement("SET statement_timeout = '35s'");
    DB::statement("SET lock_timeout = '30s'");
    $input = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
    $mode = $input['mode'] ?? null;
    if (!in_array($mode, ['admission', 'import', 'recover', 'browser', 'mail', 'mail-expired', 'rotate', 'revoke'], true)) {
        exit(2);
    }
    $owner = null;
    if ($mode !== 'admission') {
        $owner = User::findOrFail((int) $input['owner']);
        if (in_array($mode, ['import', 'rotate', 'revoke'], true)) {
            $token = PersonalAccessToken::findToken($input['bearer']);
            if ($token === null || (string) $token->tokenable_id !== (string) $owner->id
                || $token->tokenable_type !== $owner->getMorphClass()) {
                exit(2);
            }
            $owner->withAccessToken($token);
        } elseif ($mode === 'recover') {
            if (($input['proof']['email'] ?? null) !== $owner->email) {
                exit(2);
            }
        } elseif (in_array($mode, ['mail', 'mail-expired'], true)) {
            // Both processes run under the CI-generated synthetic application
            // key; the witness is never emitted and no key crosses stdout.
            $key = config('app.key');
            if (!is_string($key) || $key === ''
                || !is_string($input['challenge'] ?? null)
                || !preg_match('/^[0-9a-f]{32}$/D', $input['challenge'])
                || !is_string($input['key_witness'] ?? null)
                || !hash_equals(hash_hmac('sha256', $input['challenge'], $key), $input['key_witness'])) {
                exit(2);
            }
            $before = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            $appNow = now()->timestamp;
            $after = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            if ($appNow < $before - 2 || $appNow > $after + 2) {
                exit(2);
            }
            config(['app.url' => 'https://recovery.example.test', 'mail.default' => 'array',
                'mail.from.address' => 'sender@example.test', 'mail.from.name' => 'Synthetic']);
        } else {
            if (!is_string($input['session'] ?? null) || !preg_match('/^[a-zA-Z0-9]{40}$/D', $input['session'])
                || !is_int($input['gate'] ?? null) || $input['gate'] < 1) {
                exit(2);
            }
            $provider = app('auth')->createUserProvider('users');
            $store = new \Illuminate\Session\Store('synthetic-browser',
                new \Illuminate\Session\DatabaseSessionHandler(DB::connection(), 'sessions', 120, app()),
                $input['session']);
            $store->start();
            $browser = new \App\Services\Auth\RecoveryBoundSessionGuard('web', $provider, $store,
                hashKey: config('app.key'));
            if ($browser->user()?->getAuthIdentifier() !== $owner->getAuthIdentifier()) {
                exit(2);
            }
        }
    }
    // Actual independently authenticated/preloaded context before waiting.
    $pid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    fwrite(STDOUT, "READY ".$pid."\n");
    fflush(STDOUT);
    if ($mode === 'admission') {
        $result = app(PasswordRecoveryAdmission::class)->admit('reset', $input['email'], $input['ip']);
        $status = $result ? 'admitted' : 'limited';
    } elseif (in_array($mode, ['rotate', 'revoke'], true)) {
        $service = app(\App\Services\Auth\DeviceSessionAuthentication::class);
        if ($mode === 'rotate') {
            $result = $service->refresh($owner, $input['bearer']);
            if (($result['generation'] ?? null) !== 2) {
                exit(2);
            }
            $status = 'rotated';
        } else {
            $service->revoke($owner, $input['bearer']);
            $status = 'revoked';
        }
    } elseif ($mode === 'recover') {
        $result = app(DeviceSessionService::class)->recoverPassword($input['proof']);
        $status = $result === Password::PASSWORD_RESET ? 'recovered' : 'invalid-proof';
    } elseif (in_array($mode, ['mail', 'mail-expired'], true)) {
        $transport = \Illuminate\Support\Facades\Mail::mailer('array')->getSymfonyTransport();
        if (!$transport instanceof \Illuminate\Mail\Transport\ArrayTransport || $transport->messages()->count() !== 0
            || DB::table('jobs')->count() !== 1 || DB::table('password_reset_tokens')->count() !== 0) {
            exit(2);
        }
        // Actual Laravel worker lifecycle, with synthetic in-memory MIME
        // transport only. Parent's bounded Process and P6 lease own cleanup.
        app('queue.worker')->runNextJob('database', (string) config('queue.connections.database.queue'),
            new \Illuminate\Queue\WorkerOptions(timeout: 30, sleep: 0, maxTries: 1));
        if (DB::table('jobs')->count() !== 0 || DB::table('failed_jobs')->count() !== 0) {
            exit(2);
        }
        if ($mode === 'mail-expired') {
            if ($transport->messages()->count() !== 0 || DB::table('password_reset_tokens')->count() !== 0) {
                exit(2);
            }
            $status = 'mail-expired';
        } else {
            if ($transport->messages()->count() !== 1) {
                exit(2);
            }
            $mail = $transport->messages()->first()->getOriginalMessage();
            if (!$mail instanceof \Symfony\Component\Mime\Email || count($mail->getTo()) !== 1
                || $mail->getTo()[0]->getAddress() !== $owner->email || !is_string($mail->getHtmlBody())) {
                exit(2);
            }
            $dom = new \DOMDocument();
            if (!@$dom->loadHTML($mail->getHtmlBody(), LIBXML_NONET)) {
                exit(2);
            }
            $links = [];
            foreach ($dom->getElementsByTagName('a') as $anchor) {
                $href = $anchor->getAttribute('href');
                if (str_starts_with($href, 'https://recovery.example.test/reset-password?')) {
                    $links[] = $href;
                }
            }
            $links = array_values(array_unique($links));
            if (count($links) !== 1) {
                exit(2);
            }
            parse_str((string) parse_url($links[0], PHP_URL_QUERY), $proof);
            if (($proof['email'] ?? null) !== $owner->email || !is_string($proof['token'] ?? null)
                || !Password::broker('users')->tokenExists($owner, $proof['token'])) {
                exit(2);
            }
            $status = 'mail-delivered';
        }
    } elseif ($mode === 'browser') {
        DB::select('SELECT pg_advisory_lock_shared(?)', [$input['gate']]);
        try {
            // Save and regenerate the loaded pre-reset payload before the
            // worker explicitly rechecks its cached browser identity.
            $store->save();
            if (DB::table('sessions')->where('id', $input['session'])->exists()) {
                exit(2);
            }
            $store->migrate(true);
            $regenerated = $store->getId();
            if ($regenerated === $input['session']) {
                exit(2);
            }
            $store->save();
            $freshStore = new \Illuminate\Session\Store('synthetic-browser',
                new \Illuminate\Session\DatabaseSessionHandler(DB::connection(), 'sessions', 120, app()), $regenerated);
            $freshStore->start();
            $freshGuard = new \App\Services\Auth\RecoveryBoundSessionGuard('web', $provider, $freshStore,
                hashKey: config('app.key'));
            if ($freshGuard->user() !== null || $browser->user() !== null
                || $freshStore->get($freshGuard->getName()) !== null) {
                exit(2);
            }
            $freshStore->save();
            $status = 'browser-denied';
        } finally {
            DB::select('SELECT pg_advisory_unlock_shared(?)', [$input['gate']]);
        }
    } else {
        $result = app(TransactionService::class)->importAuthenticatedBatch($owner,
            [TransactionData::from($input['row'])], $input['operation'], $input['bearer']);
        if (isset($input['expected_receipt'])) {
            $expected = $input['expected_receipt'];
            if (!$result['replayed'] || $result['transactions']->pluck('id')->all() !== $expected['ids']
                || $result['matched_count'] !== $expected['matched_count']) {
                exit(2);
            }
        }
        $status = $result['replayed'] ? 'replayed' : 'created';
    }
    if (SyntheticPostgresDatabase::workerDatabase() !== $lease
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()
        || (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid !== $pid) {
        exit(2);
    }
    fwrite(STDOUT, $status."\n");
    exit(0);
} catch (AuthenticationException) {
    // No request/credential/exception text in worker output.
    if (!isset($lease, $pid) || SyntheticPostgresDatabase::workerDatabase() !== $lease
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()
        || (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid !== $pid) {
        exit(2);
    }
    fwrite(STDOUT, "denied\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "failed\n");
    exit(2);
}
