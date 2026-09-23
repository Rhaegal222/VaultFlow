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
