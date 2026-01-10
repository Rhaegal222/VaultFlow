<?php

namespace App\Services\AppControl;

use App\Data\AppControl\CheckAppVersionData;
use App\Data\AppControl\UpdateAppVersionData;
use App\Models\AppConfig;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Notification;
// use App\Notifications\AppUpdateNotification;

class AppVersionService
{
    public static function check(CheckAppVersionData $data): array
    {
        $config = AppConfig::where('platform', $data->platform)->first();

        if (!$config) {
            return ['update_available' => false];
        }

        $needsUpdate = version_compare($data->app_version, $config->current_version, '<');
        $isCritical = version_compare($data->app_version, $config->min_version, '<');

        return [
            'update_available' => $needsUpdate,
            'force_update' => $isCritical || $config->force_update,
            'latest_version' => $config->current_version,
            'store_url' => $config->store_url,
            'message' => $config->message_it ?? "È disponibile una nuova versione!"
        ];
    }

    public static function update(UpdateAppVersionData $data): void
    {
        $config = AppConfig::where('platform', $data->platform)->first();

        if (!$config) {
            // Create initial config if missing? Or just return?
            // KMS returns.
            return;
        }

        if (version_compare($data->app_version, $config->current_version, '>')) {
            $config->current_version = $data->app_version;
            $config->save();

            // Notification logic (TODO: Port AppUpdateNotification)
            /*
      try {
        $currentUserId = Auth::id();

        // Logic to find users to notify would require UserDevice model which might not exist in VaultFlow
        // ...
      } catch (\Exception $e) {
        Log::error("Error sending update notification: " . $e->getMessage());
      }
      */
        }
    }
}
