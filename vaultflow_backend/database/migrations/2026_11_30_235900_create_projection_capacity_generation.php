<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Empty by design: no implicit production capacity or activation.
        DB::unprepared(<<<'SQL'
            CREATE TABLE public.vaultflow_projection_capacity (
                singleton smallint PRIMARY KEY CHECK (singleton = 1),
                generation bigint NOT NULL CHECK (generation > 0),
                owner_slots integer NOT NULL CHECK (owner_slots BETWEEN 1 AND 256),
                global_slots integer NOT NULL CHECK (global_slots BETWEEN owner_slots AND 256),
                enabled boolean NOT NULL
            );
            CREATE OR REPLACE FUNCTION public.vaultflow_projection_capacity_guard() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog AS $$
            BEGIN
                IF TG_OP IN ('DELETE', 'TRUNCATE') THEN
                    RAISE EXCEPTION 'Projection configuration removal forbidden' USING ERRCODE = '23514';
                END IF;
                IF NOT pg_try_advisory_xact_lock(173420601, 256) THEN
                    RAISE EXCEPTION 'Projection configuration busy' USING ERRCODE = '55P03';
                END IF;
                IF TG_OP = 'UPDATE' THEN
                    IF NEW.singleton <> OLD.singleton OR NEW.generation <= OLD.generation THEN
                        RAISE EXCEPTION 'Projection generation must advance' USING ERRCODE = '23514';
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER vaultflow_projection_capacity_write_guard
                BEFORE INSERT OR UPDATE OR DELETE ON public.vaultflow_projection_capacity
                FOR EACH ROW EXECUTE FUNCTION public.vaultflow_projection_capacity_guard();
            CREATE TRIGGER vaultflow_projection_capacity_truncate_guard
                BEFORE TRUNCATE ON public.vaultflow_projection_capacity
                FOR EACH STATEMENT EXECUTE FUNCTION public.vaultflow_projection_capacity_guard();
            SQL);
    }

    public function down(): void
    {
        // Never silently remove a configured generation during rollback.
        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM public.vaultflow_projection_capacity) THEN
                    RAISE EXCEPTION 'Projection configuration requires reviewed rollback' USING ERRCODE = '23514';
                END IF;
            END;
            $$;
            DROP TABLE public.vaultflow_projection_capacity;
            DROP FUNCTION public.vaultflow_projection_capacity_guard();
            SQL);
    }
};
