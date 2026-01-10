<?php

namespace App\Contracts;

interface NotificationProviderInterface
{
    /**
     * Send a push notification.
     *
     * @param string $title   Notification title.
     * @param string $body    Notification body.
     * @param string $token   Device FCM token.
     * @param array  $data    Optional additional data payload.
     * @return bool           True if sent successfully.
     */
    public function sendPush(string $title, string $body, string $token, array $data = []): bool;
}
