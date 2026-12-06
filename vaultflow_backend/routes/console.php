<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Poll official feeds and summarize new financial/tax news daily.
Schedule::command('insights:fetch')->daily();

// Email opted-in users a weekly digest of what was collected.
Schedule::command('insights:digest')->weekly();

// Keep the crypto price cache warm so holdings pages don't pay the
// CoinGecko round-trip on the first request after the cache expires.
Schedule::command('crypto:refresh-prices')->everyFiveMinutes();

// Recover abandoned document attempts without replaying or posting evidence.
Schedule::command('documents:recover-expired')->everyFiveMinutes()->withoutOverlapping(10);


// Recover committed P2 commands whose dispatch or worker lease was abandoned.
Schedule::command('reconciliation:recover-runs')->everyFiveMinutes()->withoutOverlapping(10);

// Remove expired pseudonymous recovery admission buckets even without traffic.
Schedule::call(fn () => app(\App\Services\Auth\PasswordRecoveryAdmission::class)->pruneExpired())
    ->name('password-recovery-admission-prune')->everyFiveMinutes();
