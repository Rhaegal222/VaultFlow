<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_obligation_revisions', fn (Blueprint $table) => $table->unique(['salary_obligation_id', 'id'], 'p2_revision_obligation'));
        Schema::table('salary_payroll_links', fn (Blueprint $table) => $table->unique(['user_id', 'obligation_id', 'id'], 'p2_payroll_owner_obligation_link'));
        Schema::table('salary_receipt_decisions', function (Blueprint $table) {
            $table->foreign(['obligation_id', 'obligation_revision_id'], 'p2_receipt_revision_obligation')
                ->references(['salary_obligation_id', 'id'])->on('salary_obligation_revisions');
            $table->foreign(['user_id', 'obligation_id', 'payroll_link_id'], 'p2_receipt_payroll_obligation')
                ->references(['user_id', 'obligation_id', 'id'])->on('salary_payroll_links');
        });
        Schema::create('p2_active_movement_reservations', function (Blueprint $table) {
            $table->foreignUuid('movement_id')->primary()->constrained('statement_import_rows')->cascadeOnDelete();
            $table->string('role', 16);
        });
        DB::statement("ALTER TABLE p2_active_movement_reservations ADD CONSTRAINT p2_reservation_role CHECK (role IN ('transfer','salary'))");

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_validate_transfer_pair() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM statement_import_rows o
        JOIN statement_imports oi ON oi.id = o.statement_import_id
        JOIN statement_import_rows i ON i.id = NEW.inflow_row_id
        JOIN statement_imports ii ON ii.id = i.statement_import_id
        WHERE o.id = NEW.outflow_row_id
          AND oi.user_id = NEW.user_id AND ii.user_id = NEW.user_id
          AND oi.asset_id <> ii.asset_id
          AND o.amount_minor < 0 AND i.amount_minor > 0 AND o.amount_minor = -i.amount_minor
          AND oi.currency = ii.currency AND oi.currency_scale = ii.currency_scale
          AND abs(o.booking_date - i.booking_date) <= NEW.window_days
    ) THEN
        RAISE EXCEPTION 'Invalid transfer evidence relationship' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_transfer_pair_guard BEFORE INSERT OR UPDATE ON staged_transfer_reconciliations
    FOR EACH ROW EXECUTE FUNCTION p2_validate_transfer_pair();

CREATE OR REPLACE FUNCTION p2_validate_salary_allocation() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM salary_receipt_decisions d
        JOIN statement_import_rows r ON r.id = NEW.movement_id
        JOIN statement_imports i ON i.id = r.statement_import_id
        JOIN salary_payroll_links p ON p.id = d.payroll_link_id
        WHERE d.id = NEW.decision_id AND d.user_id = i.user_id
          AND r.amount_minor > 0 AND NEW.amount_minor = r.amount_minor
          AND i.currency = p.declared_currency AND i.currency_scale = 2
    ) THEN
        RAISE EXCEPTION 'Invalid salary allocation evidence relationship' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_salary_allocation_guard BEFORE INSERT OR UPDATE ON salary_receipt_allocations
    FOR EACH ROW EXECUTE FUNCTION p2_validate_salary_allocation();

CREATE OR REPLACE FUNCTION p2_reserve_active_movement() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    movement uuid;
    movement_role text;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        RAISE EXCEPTION 'Active membership cannot be updated' USING ERRCODE = '23514';
    END IF;
    IF TG_TABLE_NAME = 'staged_transfer_active_legs' THEN
        movement_role := 'transfer';
        IF TG_OP = 'DELETE' THEN
            movement := OLD.statement_import_row_id;
        ELSE
            movement := NEW.statement_import_row_id;
            IF NOT EXISTS (
                SELECT 1 FROM staged_transfer_reconciliations p
                WHERE p.id = NEW.reconciliation_id AND movement IN (p.outflow_row_id, p.inflow_row_id)
                  AND NOT EXISTS (SELECT 1 FROM staged_transfer_reversals r WHERE r.reconciliation_id = p.id)
            ) THEN
                RAISE EXCEPTION 'Invalid transfer active membership' USING ERRCODE = '23514';
            END IF;
        END IF;
    ELSE
        movement_role := 'salary';
        IF TG_OP = 'DELETE' THEN
            movement := OLD.movement_id;
        ELSE
            movement := NEW.movement_id;
            IF EXISTS (SELECT 1 FROM salary_receipt_reversals r WHERE r.decision_id = NEW.decision_id) THEN
                RAISE EXCEPTION 'Reversed salary allocation cannot be active' USING ERRCODE = '23514';
            END IF;
        END IF;
    END IF;
    IF TG_OP = 'DELETE' THEN
        DELETE FROM p2_active_movement_reservations WHERE movement_id = movement AND role = movement_role;
        RETURN OLD;
    END IF;
    INSERT INTO p2_active_movement_reservations (movement_id, role) VALUES (movement, movement_role);
    RETURN NEW;
END;
$$;
SQL);

        // Validate existing historical relationships without rewriting decisions.
        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM staged_transfer_reconciliations p
        JOIN statement_import_rows o ON o.id = p.outflow_row_id
        JOIN statement_imports oi ON oi.id = o.statement_import_id
        JOIN statement_import_rows i ON i.id = p.inflow_row_id
        JOIN statement_imports ii ON ii.id = i.statement_import_id
        WHERE oi.user_id <> p.user_id OR ii.user_id <> p.user_id OR oi.asset_id = ii.asset_id
          OR o.amount_minor >= 0 OR i.amount_minor <= 0 OR o.amount_minor <> -i.amount_minor
          OR oi.currency <> ii.currency OR oi.currency_scale <> ii.currency_scale
          OR abs(o.booking_date - i.booking_date) > p.window_days
    ) OR EXISTS (
        SELECT 1 FROM salary_receipt_allocations a
        JOIN salary_receipt_decisions d ON d.id = a.decision_id
        JOIN salary_payroll_links p ON p.id = d.payroll_link_id
        JOIN statement_import_rows r ON r.id = a.movement_id
        JOIN statement_imports i ON i.id = r.statement_import_id
        WHERE i.user_id <> d.user_id OR r.amount_minor <= 0 OR a.amount_minor <> r.amount_minor
          OR i.currency <> p.declared_currency OR i.currency_scale <> 2
    ) OR EXISTS (
        SELECT 1 FROM staged_transfer_active_legs a
        JOIN staged_transfer_reconciliations p ON p.id = a.reconciliation_id
        WHERE a.statement_import_row_id NOT IN (p.outflow_row_id, p.inflow_row_id)
          OR EXISTS (SELECT 1 FROM staged_transfer_reversals r WHERE r.reconciliation_id = p.id)
    ) OR EXISTS (
        SELECT 1 FROM salary_receipt_active a
        JOIN salary_receipt_reversals r ON r.decision_id = a.decision_id
    ) THEN
        RAISE EXCEPTION 'Existing reconciliation evidence requires review before migration' USING ERRCODE = '23514';
    END IF;
END;
$$;
INSERT INTO p2_active_movement_reservations (movement_id, role)
    SELECT statement_import_row_id, 'transfer' FROM staged_transfer_active_legs
    UNION ALL SELECT movement_id, 'salary' FROM salary_receipt_active;
CREATE TRIGGER p2_transfer_reservation_guard BEFORE INSERT OR UPDATE OR DELETE ON staged_transfer_active_legs
    FOR EACH ROW EXECUTE FUNCTION p2_reserve_active_movement();
CREATE TRIGGER p2_salary_reservation_guard BEFORE INSERT OR UPDATE OR DELETE ON salary_receipt_active
    FOR EACH ROW EXECUTE FUNCTION p2_reserve_active_movement();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER p2_salary_reservation_guard ON salary_receipt_active;
DROP TRIGGER p2_transfer_reservation_guard ON staged_transfer_active_legs;
DROP TRIGGER p2_salary_allocation_guard ON salary_receipt_allocations;
DROP TRIGGER p2_transfer_pair_guard ON staged_transfer_reconciliations;
DROP FUNCTION p2_reserve_active_movement();
DROP FUNCTION p2_validate_salary_allocation();
DROP FUNCTION p2_validate_transfer_pair();
SQL);
        Schema::dropIfExists('p2_active_movement_reservations');
        Schema::table('salary_receipt_decisions', function (Blueprint $table) {
            $table->dropForeign('p2_receipt_payroll_obligation');
            $table->dropForeign('p2_receipt_revision_obligation');
        });
        Schema::table('salary_payroll_links', fn (Blueprint $table) => $table->dropUnique('p2_payroll_owner_obligation_link'));
        Schema::table('salary_obligation_revisions', fn (Blueprint $table) => $table->dropUnique('p2_revision_obligation'));
    }
};
