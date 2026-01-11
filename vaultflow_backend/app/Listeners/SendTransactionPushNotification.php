<?php

namespace App\Listeners;

use App\Contracts\NotificationProviderInterface;
use App\Events\TransactionCreatedEvent;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Send FCM push notification when a transaction is created via SmartCapture.
 */
class SendTransactionPushNotification implements ShouldQueue
{
    public function __construct(
        protected NotificationProviderInterface $notificationProvider
    ) {}

    public function handle(TransactionCreatedEvent $event): void
    {
        // Only send push for SmartCapture transactions
        if ($event->source !== 'smart_capture') {
            return;
        }

        $user = \App\Models\User::find($event->userId);

        if (!$user || !$user->fcm_token) {
            return;
        }

        $amount = number_format($event->transaction['amount'] ?? 0, 2, ',', '.');
        $category = $event->transaction['category'] ?? 'N/A';

        $this->notificationProvider->sendPush(
            title: '✅ Transazione Registrata',
            body: "€{$amount} - {$category}",
            token: $user->fcm_token,
            data: [
                'type' => 'transaction_created',
                'transaction_id' => (string) ($event->transaction['id'] ?? ''),
            ]
        );
    }
}
