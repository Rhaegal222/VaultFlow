<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Jobs\DeliverPasswordRecovery;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/** Queue every syntactically valid admitted request, without an account lookup. */
final class PasswordRecoveryDelivery
{
    public function enqueue(#[\SensitiveParameter] string $email): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 0
            || $db->getPdo()->inTransaction() || $db->getReadPdo() !== $db->getPdo()
            || !empty(config('database.connections.'.$db->getName().'.read'))
            || !empty(config('database.connections.'.$db->getName().'.write'))
            || config('queue.connections.database.driver') !== 'database'
            || (config('queue.connections.database.connection') ?? $db->getName()) !== $db->getName()
            || config('queue.connections.database.table') !== 'jobs'
            || (int) config('queue.connections.database.retry_after') <= 30
            || !is_string(config('app.key')) || config('app.key') === ''
            || !app()->bound(\Illuminate\Contracts\Encryption\Encrypter::class)) {
            throw new RuntimeException('Recovery delivery unavailable.');
        }
        // Reject unavailable/unsafe mail configuration before durable receipt,
        // equally for existing and absent accounts; the worker rechecks it.
        app(PasswordRecoveryMailContext::class)->validate();
        $queue = Queue::connection('database');
        if (!$queue instanceof DatabaseQueue || $queue->getDatabase() !== $db) {
            throw new RuntimeException('Recovery delivery unavailable.');
        }
        $epoch = (int) $db->selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
        $id = $queue->push(new DeliverPasswordRecovery($email, $epoch));
        if ($id === null || $id === false) {
            throw new RuntimeException('Recovery delivery unavailable.');
        }
    }
}
