<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AppConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configs = [
            [
                'platform' => 'ios',
                'current_version' => '1.0.0',
                'min_version' => '1.0.0',
                'force_update' => false,
                'store_url' => 'https://apps.apple.com/us/app/vaultflow-mobile/idXXXXXXXXXX',
                'message_it' => 'Aggiorna l\'app per le nuove funzionalità!',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'platform' => 'android',
                'current_version' => '1.0.0',
                'min_version' => '1.0.0',
                'force_update' => false,
                'store_url' => 'https://play.google.com/store/apps/details?id=com.vaultflow.app',
                'message_it' => 'Aggiorna l\'app per le nuove funzionalità!',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ];

        foreach ($configs as $config) {
            DB::table('app_configs')->updateOrInsert(
                ['platform' => $config['platform']],
                $config
            );
        }
    }
}
