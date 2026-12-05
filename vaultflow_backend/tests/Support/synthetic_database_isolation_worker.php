<?php

declare(strict_types=1);

// Independent synthetic database lease; no runtime binding.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Tests\Support\SyntheticPostgresDatabase as Lease;

try {
    $result = null;
    Lease::run(static function () use (&$result): void {
        $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
        $migration->up();
        $empty = DB::table('public.vaultflow_projection_capacity')->count();
        DB::statement('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 3, 1, 1, true)');
        $result = ['database' => Lease::current(), 'empty' => $empty,
            'generation' => (int) DB::table('public.vaultflow_projection_capacity')->value('generation')];
    });
    fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR)."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent synthetic database scenario failed.\n");
    exit(1);
}
