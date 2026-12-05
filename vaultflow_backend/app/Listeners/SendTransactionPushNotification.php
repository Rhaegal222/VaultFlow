<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\NotificationProviderInterface;
use App\Events\TransactionCreatedEvent;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Old queued events must not bypass the notification review boundary (#34). */
class SendTransactionPushNotification implements ShouldQueue
{
    public function __construct(protected NotificationProviderInterface $notificationProvider) {}

    public function handle(#[\SensitiveParameter] TransactionCreatedEvent $event): void
    {
        // The single user-level FCM token is not an authorized device registration.
        // Do not read financial fields, resolve recipients, log or invoke the transport.
    }
}
