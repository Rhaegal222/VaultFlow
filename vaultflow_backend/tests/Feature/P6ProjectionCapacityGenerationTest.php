<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Infrastructure\ProjectionCapacityGeneration;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDOException;
use RuntimeException;
use Tests\TestCase;
use Tests\Support\SyntheticPostgresDatabase;

final class P6ProjectionCapacityGenerationTest extends TestCase
{
    private function peer(string $name): Connection
    {
        config(['database.connections.'.$name => config('database.connections.pgsql')]);
        $this->beforeApplicationDestroyed(static fn () => DB::purge($name));
        return DB::connection($name);
    }

    public function test_generation_fences_mixed_workers_and_configuration_changes(): void
    {
        SyntheticPostgresDatabase::run(fn () => $this->generationScenario());
    }

    private function generationScenario(): void
    {
        $admin = DB::connection();
        $pdo = $admin->getPdo();
        self::assertSame(SyntheticPostgresDatabase::current(), $pdo->query('SELECT current_database()')->fetchColumn());
        self::assertFalse($pdo->inTransaction());
        $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
        self::assertFalse((bool) $pdo->query("SELECT to_regclass('public.vaultflow_projection_capacity') IS NOT NULL")->fetchColumn());
        $migration->up();
        // This fixture must never overwrite preexisting configuration.
        self::assertSame(0, (int) $pdo->query('SELECT count(*) FROM public.vaultflow_projection_capacity')->fetchColumn());
        $first = $this->peer('projection_generation_first');
        $second = $this->peer('projection_generation_second');
        $third = $this->peer('projection_generation_third');
        $a = new ProjectionCapacityGeneration();
        $never = static fn () => self::fail('Denied generation executed.');
        try {
            self::assertNull($a->runLaravel($first, 901, 1, 1, 2, $never));
            $pdo->exec('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 1, 1, 2, true)');
            self::assertSame('first', $a->runLaravel($first, 901, 1, 1, 2,
                function (Connection $db) use ($a, $second, $third, $pdo, $never): string {
                    self::assertSame('on', $db->getPdo()->query('SHOW transaction_read_only')->fetchColumn());
                    self::assertSame('repeatable read', $db->getPdo()->query('SHOW transaction_isolation')->fetchColumn());
                    self::assertNull($a->runLaravel($second, 902, 2, 1, 3, $never));
                    self::assertNull($a->runLaravel($second, 902, 1, 1, 3, $never));
                    self::assertNull($a->runLaravel($second, 901, 1, 2, 2, $never));
                    self::assertSame('second', $a->runLaravel($second, 902, 1, 1, 2,
                        function () use ($a, $third, $never): string {
                            self::assertNull($a->runLaravel($third, 903, 1, 1, 2, $never));
                            return 'second';
                        }));
                    try {
                        $pdo->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2, global_slots = 1');
                        self::fail('Configuration changed during active work.');
                    } catch (PDOException $error) {
                        self::assertSame('55P03', (string) $error->getCode());
                    }
                    return 'first';
                }));
            $pdo->exec('UPDATE public.vaultflow_projection_capacity SET generation = 2, global_slots = 1');
            self::assertNull($a->runLaravel($first, 901, 1, 1, 2, $never));
            self::assertSame('new', $a->runLaravel($second, 902, 2, 1, 1, static fn () => 'new'));
            try {
                $a->runLaravel($first, 901, 2, 1, 1, static function (): string {
                    throw new RuntimeException('Synthetic failure.');
                });
                self::fail('Expected work failure.');
            } catch (RuntimeException $error) {
                self::assertSame('Synthetic failure.', $error->getMessage());
            }
            $pdo->exec('UPDATE public.vaultflow_projection_capacity SET generation = 3, enabled = false');
            self::assertNull($a->runLaravel($first, 901, 3, 1, 1, $never));
            foreach (['UPDATE public.vaultflow_projection_capacity SET enabled = true',
                'DELETE FROM public.vaultflow_projection_capacity',
                'TRUNCATE public.vaultflow_projection_capacity'] as $sql) {
                try {
                    $pdo->exec($sql);
                    self::fail('Invalid configuration mutation accepted.');
                } catch (PDOException $error) {
                    self::assertSame('23514', (string) $error->getCode());
                }
            }
        } finally {
            // The owned database lease performs cleanup after peer disconnects.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}
