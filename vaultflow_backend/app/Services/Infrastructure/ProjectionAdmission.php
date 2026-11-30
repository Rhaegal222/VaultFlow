<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use Closure;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Unwired PostgreSQL admission primitive for bounded, read-only projection work.
 * All callers must use the same database and one reviewed capacity generation.
 * Limits are trusted server inputs, never request parameters. No production defaults.
 */
final class ProjectionAdmission
{
    // Implementation work bound, not an approved deployment capacity.
    private const MAX_SLOTS = 256;
    private const GLOBAL_NAMESPACE = 173420601;

    public function __construct(private readonly PDO $connection) {}

    /**
     * The callback must use this PDO, remain read-only and return a fully
     * materialized response, without streaming, external effects or transactions.
     * null means contention; infrastructure failures throw, never admit.
     */
    public function tryRun(int $ownerId, int $ownerSlots, int $globalSlots, Closure $work): ?string
    {
        if ($ownerId < 1 || $ownerSlots < 1 || $globalSlots < $ownerSlots
            || $globalSlots > self::MAX_SLOTS
            || $this->connection->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || $this->connection->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION
            || $this->connection->inTransaction()) {
            throw new RuntimeException('Invalid projection admission context.');
        }

        $this->connection->beginTransaction();
        try {
            $this->connection->exec('SET TRANSACTION READ ONLY');
            // Separate one-bigint and two-int advisory key spaces. Hash
            // collisions among owner slots can deny capacity, not add it.
            $owner = $this->connection->prepare(
                "SELECT pg_try_advisory_xact_lock(hashtextextended('vaultflow:projection:owner:' || CAST(? AS text) || ':' || CAST(? AS text), 0))"
            );
            $global = $this->connection->prepare(
                'SELECT pg_try_advisory_xact_lock(CAST(? AS integer), CAST(? AS integer))'
            );
            if (! $this->acquire($owner, $ownerId, $ownerSlots)
                || ! $this->acquire($global, self::GLOBAL_NAMESPACE, $globalSlots)) {
                $this->connection->rollBack();
                return null;
            }

            $result = $work($this->connection);
            if (! is_string($result) || ! $this->connection->inTransaction()) {
                throw new RuntimeException('Invalid projection admission result.');
            }
            // Commit on this exact connection before allowing a result to leave.
            $this->connection->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $e;
        }
    }

    private function acquire(\PDOStatement $statement, int $scope, int $slots): bool
    {
        for ($slot = 0; $slot < $slots; $slot++) {
            $statement->execute([$scope, $slot]);
            $value = $statement->fetchColumn();
            $statement->closeCursor();
            if ($value === true || $value === 't') {
                return true;
            }
        }
        return false;
    }
}
