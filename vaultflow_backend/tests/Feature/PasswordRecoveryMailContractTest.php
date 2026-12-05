<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\PasswordRecoveryAdmission;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class PasswordRecoveryMailContractTest extends TestCase
{
    // Admission/queue must commit independently at root level. Reuse the
    // existing P6 disposable PostgreSQL lease, not RefreshDatabase savepoints.
    private function isolated(\Closure $scenario): void
    {
        \Tests\Support\SyntheticPostgresDatabase::run(function () use ($scenario): void {
            self::assertSame(\Tests\Support\SyntheticPostgresDatabase::current(),
                \Illuminate\Support\Facades\DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            $scenario();
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            self::assertFalse(\Illuminate\Support\Facades\DB::connection()->getPdo()->inTransaction());
        });
    }

    private function setupMail(): ArrayTransport
    {
        config(['app.url' => 'https://recovery.example.test', 'mail.default' => 'array',
            'mail.from.address' => 'sender@example.test', 'mail.from.name' => 'Synthetic',
            'session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
        Mail::purge('array');
        $transport = Mail::mailer('array')->getSymfonyTransport();
        self::assertInstanceOf(ArrayTransport::class, $transport);
        return $transport;
    }

    public function test_real_encrypted_job_renders_mail_and_browser_form_consumes_proof_once(): void
    {
        $this->isolated(function (): void {
            $transport = $this->setupMail();
            $owner = User::factory()->create(['email' => 'known@example.test', 'password' => 'Synthetic-old-2026!']);
            $old = $owner->createToken('Synthetic access', ['*'], now()->addHour());
            $headers = ['Host' => 'untrusted.example.test', 'X-Forwarded-Host' => 'untrusted.example.test',
                'X-Forwarded-Proto' => 'http'];
            $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email], $headers)->assertOk();
            $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'absent@example.test'], $headers)->assertOk();
            self::assertSame($known->json(), $unknown->json());
            $this->assertDatabaseCount('jobs', 2);
            $this->assertDatabaseCount('password_reset_tokens', 0);
            self::assertCount(0, $transport->messages());
            foreach (DB::table('jobs')->pluck('payload') as $payload) {
                $decoded = json_decode($payload, true, 16, JSON_THROW_ON_ERROR);
                self::assertFalse(str_starts_with($decoded['data']['command'], 'O:'));
                self::assertFalse(str_contains($payload, '@example.test'));
            }
            for ($i = 0; $i < 2; $i++) {
                $job = Queue::connection('database')->pop();
                self::assertNotNull($job);
                $job->fire();
            }
            self::assertCount(1, $transport->messages());
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_reset_tokens', 1);
            $mail = $transport->messages()->first()->getOriginalMessage();
            self::assertInstanceOf(\Symfony\Component\Mime\Email::class, $mail);
            self::assertSame($owner->email, $mail->getTo()[0]->getAddress());
            self::assertCount(1, $mail->getTo());
            $html = $mail->getHtmlBody();
            self::assertTrue(is_string($html) && !str_contains($html, 'untrusted.example.test'));
            $dom = new \DOMDocument();
            self::assertTrue(@$dom->loadHTML($html, LIBXML_NONET));
            $links = [];
            foreach ($dom->getElementsByTagName('a') as $anchor) {
                $href = $anchor->getAttribute('href');
                if (str_starts_with($href, 'https://recovery.example.test/reset-password?')) {
                    $links[] = $href;
                }
            }
            // A button and a fallback URL may repeat the same proof.
            $links = array_values(array_unique($links));
            self::assertCount(1, $links);
            $link = parse_url($links[0]);
            parse_str($link['query'], $query);
            self::assertSame($owner->email, $query['email']);
            self::assertTrue(is_string($query['token']) && $query['token'] !== '');
            $page = $this->get($link['path'].'?'.$link['query'])->assertOk()
                ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Frame-Options', 'DENY');
            self::assertTrue($page->headers->hasCacheControlDirective('no-store'));
            self::assertFalse($page->headers->has('Set-Cookie'));
            $this->assertDatabaseCount('password_reset_tokens', 1);
            $form = new \DOMDocument();
            self::assertTrue(@$form->loadHTML($page->getContent(), LIBXML_NONET));
            $forms = $form->getElementsByTagName('form');
            self::assertSame(1, $forms->length);
            $action = $forms->item(0)->getAttribute('action');
            self::assertSame('/api/v1/auth/reset-password', $action);
            $input = [];
            foreach ($forms->item(0)->getElementsByTagName('input') as $field) {
                if ($field->getAttribute('type') === 'hidden') {
                    $input[$field->getAttribute('name')] = $field->getAttribute('value');
                }
            }
            self::assertTrue(hash_equals($query['token'], $input['token']));
            self::assertSame($owner->email, $input['email']);
            $input += ['password' => 'Synthetic-new-2026!', 'password_confirmation' => 'Synthetic-new-2026!'];
            $this->post($action, $input)->assertOk()->assertHeader('Pragma', 'no-cache');
            $this->post($action, $input)->assertStatus(400)->assertJsonPath('errors.code', 'AUTH_RECOVERY_INVALID');
            self::assertTrue(Hash::check($input['password'], $owner->fresh()->password));
            self::assertNull(PersonalAccessToken::findToken($old->plainTextToken));
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

    public function test_unsafe_mail_configuration_and_worker_drift_fail_without_proof(): void
    {
        $this->isolated(function (): void {
            $transport = $this->setupMail();
            $owner = User::factory()->create(['email' => 'known@example.test']);
            foreach (['log', 'failover'] as $name) {
                config(['mail.default' => $name]);
                $a = $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertStatus(500);
                $b = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'absent@example.test'])->assertStatus(500);
                self::assertSame($a->json(), $b->json());
                DB::table('password_recovery_rate_buckets')->update(['expires_at' => 0]);
            }
            config(['mail.default' => 'array', 'app.url' => 'https://recovery.example.test']);
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertOk();
            config(['app.url' => 'https://recovery.example.test/other']);
            $job = Queue::connection('database')->pop();
            self::assertNotNull($job);
            $job->fire();
            self::assertCount(0, $transport->messages());
            $this->assertDatabaseCount('password_reset_tokens', 0);
            $this->assertDatabaseCount('jobs', 0);
        });
    }

    public function test_untrusted_forwarded_origins_do_not_multiply_peer_quota(): void
    {
        $this->isolated(function (): void {
            $this->setupMail();
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
            for ($i = 1; $i <= 11; $i++) {
                $response = $this->postJson('/api/v1/auth/forgot-password',
                    ['email' => 'synthetic-'.$i.'@example.test'],
                    ['X-Forwarded-For' => '198.51.100.'.$i, 'Forwarded' => 'for=198.51.100.'.$i]);
                $response->assertStatus($i <= 10 ? 200 : 429);
            }
            $this->assertDatabaseCount('jobs', 10);
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

    public function test_wildcard_proxy_and_malformed_recovery_page_fail_closed(): void
    {
        $this->isolated(function (): void {
            $this->setupMail();
            \Illuminate\Http\Middleware\TrustProxies::at('*');
            try {
                $this->postJson('/api/v1/auth/forgot-password', ['email' => 'synthetic@example.test'],
                    ['X-Forwarded-For' => '198.51.100.10'])->assertStatus(500)
                    ->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                $this->postJson('/api/v1/auth/reset-password', ['email' => 'synthetic@example.test'],
                    ['X-Forwarded-For' => '198.51.100.11'])->assertStatus(500)
                    ->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
            } finally {
                \Illuminate\Http\Middleware\TrustProxies::flushState();
                \Illuminate\Http\Request::setTrustedProxies([], 0);
            }
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_recovery_rate_buckets', 0);
            $page = $this->get('/reset-password?token%5B%5D=synthetic&email=synthetic%40example.test')
                ->assertStatus(400)->assertHeader('Referrer-Policy', 'no-referrer');
            self::assertTrue($page->headers->hasCacheControlDirective('no-store'));
            self::assertFalse($page->headers->has('Set-Cookie'));
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

    public function test_dynamic_and_explicit_proxy_topologies_are_denied_for_both_recovery_actions(): void
    {
        $this->isolated(function (): void {
            $this->setupMail();
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
            $topologies = [
                ['REMOTE_ADDR'], ['192.0.2.10'], ['192.0.2.0/24'],
                ['0.0.0.0/0'], ['::/0'], ['0.0.0.0/1', '128.0.0.0/1'], '**',
            ];
            try {
                foreach ($topologies as $proxies) {
                    \Illuminate\Http\Middleware\TrustProxies::at($proxies);
                    foreach (['forgot-password', 'reset-password'] as $action) {
                        $this->postJson('/api/v1/auth/'.$action, ['email' => 'synthetic@example.test'],
                            ['X-Forwarded-For' => '198.51.100.10', 'Forwarded' => 'for=198.51.100.11'])
                            ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                    }
                    $this->assertDatabaseCount('jobs', 0);
                    $this->assertDatabaseCount('password_recovery_rate_buckets', 0);
                }
                // Also exercise the configuration-driven REMOTE_ADDR expansion.
                \Illuminate\Http\Middleware\TrustProxies::flushState();
                config(['trustedproxy.proxies' => ['REMOTE_ADDR']]);
                $this->postJson('/api/v1/auth/forgot-password', ['email' => 'synthetic@example.test'],
                    ['X-Forwarded-For' => '198.51.100.12'])->assertStatus(500)
                    ->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                $this->assertDatabaseCount('jobs', 0);
                $this->assertDatabaseCount('password_recovery_rate_buckets', 0);
            } finally {
                config(['trustedproxy.proxies' => null]);
                \Illuminate\Http\Middleware\TrustProxies::flushState();
                \Illuminate\Http\Request::setTrustedProxies([], 0);
            }
            // Direct peer admission remains available; headers are ignored.
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'synthetic@example.test'],
                ['X-Forwarded-For' => '198.51.100.13'])->assertOk();
            $bucket = hash_hmac('sha256', 'recovery:origin:'.bin2hex(inet_pton('192.0.2.10')), config('app.key'));
            $this->assertDatabaseHas('password_recovery_rate_buckets', ['bucket' => $bucket, 'attempts' => 1]);
            $this->assertDatabaseCount('jobs', 1);
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

    public function test_synthetic_key_and_database_clock_bound_recovery_admission(): void
    {
        $this->isolated(function (): void {
            $this->setupMail();
            $key = config('app.key');
            self::assertTrue(is_string($key) && $key !== '');
            $before = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            $appNow = now()->timestamp;
            $after = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            self::assertTrue($appNow >= $before - 2 && $appNow <= $after + 2, 'Synthetic runner clocks disagree.');
            $admission = app(PasswordRecoveryAdmission::class);
            self::assertTrue($admission->admit('forgot', 'synthetic@example.test', '192.0.2.1'));
            $account = hash_hmac('sha256', 'recovery:forgot:account:synthetic@example.test', $key);
            $expiry = (int) DB::table('password_recovery_rate_buckets')->where('bucket', $account)->value('expires_at');
            self::assertTrue($expiry >= $before + 60 && $expiry <= $after + 63);
            self::assertFalse($admission->admit('forgot', 'SYNTHETIC@example.test', '::ffff:192.0.2.1'));
            self::assertFalse(DB::table('password_recovery_rate_buckets')->where('bucket', 'like', '%example.test%')->exists());
            config(['app.key' => '']);
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'other@example.test'])
                ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
            $this->assertDatabaseCount('jobs', 0);
        });
    }

    public function test_unqualified_smtp_and_failed_real_transport_do_not_leave_a_proof(): void
    {
        $this->isolated(function (): void {
            $this->setupMail();
            $owner = User::factory()->create(['email' => 'delivery-failure@example.test']);
            // Only inspect transport configuration; never connect to SMTP.
            config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test',
                'mail.mailers.smtp.port' => 25, 'mail.mailers.smtp.scheme' => 'smtp',
                'mail.mailers.smtp.url' => null, 'mail.mailers.smtp.timeout' => 5]);
            Mail::purge('smtp');
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])
                ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
            $this->assertDatabaseCount('jobs', 0);
            DB::table('password_recovery_rate_buckets')->update(['expires_at' => 0]);

            // A genuine notification render reaches the synthetic transport,
            // which fails after proof creation. The outer transaction rolls back.
            config(['mail.default' => 'array']);
            Mail::purge('array');
            Mail::extend('array', static fn () => new class extends ArrayTransport {
                public function send(\Symfony\Component\Mime\RawMessage $message,
                    ?\Symfony\Component\Mailer\Envelope $envelope = null): ?\Symfony\Component\Mailer\SentMessage
                {
                    throw new \RuntimeException('Synthetic transport failure.');
                }
            });
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertOk();
            $job = Queue::connection('database')->pop();
            self::assertNotNull($job);
            $job->fire();
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_reset_tokens', 0);
            $this->assertDatabaseCount('failed_jobs', 0);
        });
    }

    public function test_ambient_rollback_cannot_acknowledge_queue_or_erase_committed_quota(): void
    {
        $this->isolated(function (): void {
            $this->setupMail();
            DB::beginTransaction();
            try {
                $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ambient@example.test'])
                    ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                $this->postJson('/api/v1/auth/reset-password', ['email' => 'ambient@example.test'])
                    ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                try {
                    app(\App\Services\Auth\PasswordRecoveryDelivery::class)->enqueue('ambient@example.test');
                    self::fail('Ambient queue admission was accepted.');
                } catch (\RuntimeException) {
                    self::assertSame(1, DB::transactionLevel());
                }
            } finally {
                DB::rollBack();
            }
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_recovery_rate_buckets', 0);
            // Once admitted at root, downstream mail configuration failure
            // cannot refund the account's charged quota.
            config(['mail.default' => 'log']);
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'downstream@example.test'])
                ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
            config(['mail.default' => 'array']);
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'downstream@example.test'])
                ->assertStatus(429)->assertJsonPath('errors.code', 'AUTH_RECOVERY_THROTTLED');
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

}
