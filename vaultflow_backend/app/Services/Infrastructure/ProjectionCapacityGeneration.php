<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use Closure;
use Illuminate\Database\Connection;
use PDO;
use RuntimeException;

/**
 * Unwired candidate for one reviewed, database-authoritative capacity generation.
 * Requires a dedicated nonpersistent physical PostgreSQL session (no transaction
 * pooler), trusted callbacks, and all projection workers using this entrypoint.
 */
final class ProjectionCapacityGeneration
{
    // Same two-int namespace as ProjectionAdmission, outside slot range 0..255.
    private const LOCK = '173420601, 256';

    public function runLaravel(Connection $db, int $ownerId, int $generation, int $ownerSlots, int $globalSlots, Closure $work): ?string
    {
        $pdo = $db->getPdo();
        if ($ownerId < 1 || $generation < 1 || $ownerSlots < 1 || $globalSlots < $ownerSlots
            || $globalSlots > 256 || $db->transactionLevel() !== 0 || $pdo->inTransaction()
            || $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(PDO::ATTR_PERSISTENT)) {
            throw new RuntimeException('Invalid projection generation context.');
        }

        // Do not accidentally stack a session lock already held by this session.
        // pg_locks reports live lock state rather than a historical row snapshot.
        $held = $pdo->query("SELECT EXISTS (SELECT 1 FROM pg_locks WHERE locktype = 'advisory'
            AND pid = pg_backend_pid() AND classid = 173420601 AND objid = 256 AND objsubid = 2 AND granted)")->fetchColumn();
        if (self::yes($held)) {
            throw new RuntimeException('Projection generation lock already held.');
        }

        $pid = (int) $pdo->query('SELECT pg_backend_pid()')->fetchColumn();
        // Acquire before the read-only REPEATABLE READ transaction starts. An
        // advisory lock taken inside an already established snapshot could see
        // stale authority after a concurrent configuration update commits.
        if (! self::yes($pdo->query('SELECT pg_try_advisory_lock_shared('.self::LOCK.')')->fetchColumn())) {
            return null;
        }

        try {
            if ((int) $pdo->query('SELECT pg_backend_pid()')->fetchColumn() !== $pid || $db->getPdo() !== $pdo) {
                throw new RuntimeException('Projection generation session changed.');
            }
            $row = $pdo->query('SELECT generation, owner_slots, global_slots, enabled FROM public.vaultflow_projection_capacity WHERE singleton = 1')->fetch(PDO::FETCH_ASSOC);
            if ($row === false || ! self::yes($row['enabled'])
                || (string) $row['generation'] !== (string) $generation
                || (string) $row['owner_slots'] !== (string) $ownerSlots
                || (string) $row['global_slots'] !== (string) $globalSlots) {
                return null;
            }

            return (new ProjectionAdmission($pdo))->tryRunLaravel($db, $ownerId, $ownerSlots, $globalSlots, $work);
        } finally {
            // Never return a successful result if the physical session changed
            // or the generation lock could not be released. A lost session
            // releases its locks server-side; the caller must discard it.
            if ($db->getPdo() !== $pdo || (int) $pdo->query('SELECT pg_backend_pid()')->fetchColumn() !== $pid
                || ! self::yes($pdo->query('SELECT pg_advisory_unlock_shared('.self::LOCK.')')->fetchColumn())) {
                throw new RuntimeException('Projection generation lock release failed.');
            }
        }
    }

    private static function yes(mixed $value): bool
    {
        return $value === true || $value === 't' || $value === '1' || $value === 1;
    }
}
