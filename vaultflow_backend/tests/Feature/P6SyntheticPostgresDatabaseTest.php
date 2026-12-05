<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use RuntimeException;
use Tests\Support\SyntheticPostgresDatabase as Lease;
use Tests\TestCase;

final class P6SyntheticPostgresDatabaseTest extends TestCase
{
    private function globalFingerprint(): array
    {
        $table = DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::text AS name")->name;
        return [
            'table' => $table,
            'function' => DB::selectOne("SELECT to_regprocedure('public.vaultflow_projection_capacity_guard()')::text AS name")->name,
            'rows' => $table === null ? null : DB::table('public.vaultflow_projection_capacity')->orderBy('singleton')->get()->all(),
        ];
    }

    public function test_two_complete_migration_cycles_restore_root_and_do_not_mutate_shared_capacity(): void
    {
        $original = config('database.connections');
        $before = $this->globalFingerprint();
        $names = [];
        for ($i = 0; $i < 2; ++$i) {
            Lease::run(function () use (&$names): void {
                $name = Lease::current();
                $names[] = $name;
                self::assertNull(DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::text AS name")->name);
                $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
                self::assertSame(0, DB::table('public.vaultflow_projection_capacity')->count());
                config(['database.connections.p6_int01_peer' => config('database.connections.pgsql')]);
                $peer = DB::connection('p6_int01_peer');
                self::assertSame($name, $peer->selectOne('SELECT current_database() AS name')->name);
                self::assertNotSame(DB::connection()->getPdo(), $peer->getPdo());
                self::assertNotSame(DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $peer->selectOne('SELECT pg_backend_pid() AS pid')->pid);
                self::assertSame(0, $peer->table('public.vaultflow_projection_capacity')->count());
            });
            self::assertSame($original, config('database.connections'));
            self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
            self::assertEquals($before, $this->globalFingerprint());
            self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [end($names)])->n);
        }
        self::assertNotSame($names[0], $names[1]);
    }

    public function test_exception_restores_configuration_and_only_owned_database_is_removed(): void
    {
        $original = config('database.connections');
        $before = $this->globalFingerprint();
        $name = null;
        try {
            Lease::run(function () use (&$name): void {
                $name = Lease::current();
                throw new RuntimeException('Synthetic scenario exception.');
            });
            self::fail('Expected scenario exception.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic scenario exception.', $error->getMessage());
        }
        self::assertTrue(Lease::isScenarioName($name));
        self::assertSame($original, config('database.connections'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        self::assertEquals($before, $this->globalFingerprint());
        self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_database WHERE datname = ?', [$name])->n);
    }

    public function test_unapproved_database_is_rejected_before_connection_switch(): void
    {
        $original = config('database.connections.pgsql');
        config(['database.connections.pgsql.database' => 'unapproved_database']);
        try {
            Lease::run(static fn () => self::fail('Unapproved lease executed.'));
            self::fail('Expected admission rejection.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic database lease requires the isolated root test database.', $error->getMessage());
        } finally {
            config(['database.connections.pgsql' => $original]);
        }
        foreach (['vaultflow_test', 'postgres', 'vaultflow_test_int01_unsafe', '', null] as $name) {
            self::assertFalse(Lease::isScenarioName($name));
        }
    }

    public function test_original_migration_empty_rollback_and_configured_rollback_fail_closed(): void
    {
        Lease::run(function (): void {
            $migration = require database_path('migrations/2026_11_30_235900_create_projection_capacity_generation.php');
            $migration->up();
            self::assertSame(0, DB::table('public.vaultflow_projection_capacity')->count());
            $migration->down();
            self::assertNull(DB::selectOne("SELECT to_regclass('public.vaultflow_projection_capacity')::text AS name")->name);
            $migration->up();
            DB::statement('INSERT INTO public.vaultflow_projection_capacity VALUES (1, 2, 1, 1, true)');
            foreach ([
                fn () => $migration->down(),
                fn () => DB::statement('UPDATE public.vaultflow_projection_capacity SET generation = 1'),
                fn () => DB::statement('DELETE FROM public.vaultflow_projection_capacity'),
                fn () => DB::statement('TRUNCATE public.vaultflow_projection_capacity'),
            ] as $forbidden) {
                try {
                    $forbidden();
                    self::fail('Forbidden capacity operation accepted.');
                } catch (QueryException $error) {
                    self::assertSame('23514', (string) $error->getCode());
                }
            }
            $row = DB::table('public.vaultflow_projection_capacity')->sole();
            self::assertSame(2, (int) $row->generation);
            self::assertTrue((bool) $row->enabled);
        });
    }
}
