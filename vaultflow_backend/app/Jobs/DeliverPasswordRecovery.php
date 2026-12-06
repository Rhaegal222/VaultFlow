<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\AuthService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Accepted requests have identical HTTP behavior; only the worker discovers
 * whether an account exists. Do not retry issuance or expose delivery errors.
 */
final class DeliverPasswordRecovery implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;
    public int $timeout = 30;
    public bool $failOnTimeout = true;

    public function __construct(
        #[\SensitiveParameter] private readonly string $email,
        private readonly int $requestedAt,
    ) {}

    public function handle(AuthService $auth): void
    {
        try {
            $db = DB::connection();
            if ($db->getDriverName() !== 'pgsql') {
                throw new \RuntimeException('Recovery delivery unavailable.');
            }
            $now = (int) $db->selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            // Do not create a delayed new proof after the issuance window.
            if ($this->requestedAt > $now || $now - $this->requestedAt >= 60) {
                Log::warning('Password recovery delivery expired.');
                return;
            }
            app(\App\Services\Auth\PasswordRecoveryMailContext::class)->deliver(
                fn () => $auth->forgotPassword(['email' => $this->email, 'requested_at' => $this->requestedAt])
            );
        } catch (Throwable) {
            // Fixed diagnostic: no exception, identifier, link or credential.
            try {
                Log::warning('Password recovery delivery failed.');
            } catch (Throwable) {
                // A failed diagnostic is not permission to retry issuance.
            }
        }
    }
}
