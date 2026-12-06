<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\NotificationProviderInterface;

/**
 * Transport held fail closed (#34). No credentials, provider request or payload
 * logging until owner/device registry, preferences and minimal payload are reviewed.
 */
class FcmHttpProvider implements NotificationProviderInterface
{
    public function sendPush(
        #[\SensitiveParameter] string $title,
        #[\SensitiveParameter] string $body,
        #[\SensitiveParameter] string $token,
        #[\SensitiveParameter] array $data = [],
    ): bool {
        return false;
    }
}
