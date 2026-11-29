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
        Schema::table('staged_transfer_reconciliations', function (Blueprint $table) {
            $table->string('decision_kind', 24)->default('exact');
            $table->bigInteger('residual_minor')->default(0);
            $table->string('residual_classification', 16)->nullable();
            $table->string('review_digest', 64)->nullable();
            $table->text('encrypted_review_reason')->nullable();
        });
        DB::statement("ALTER TABLE staged_transfer_reconciliations ADD CONSTRAINT p2_transfer_review_kind CHECK ((decision_kind = 'exact' AND residual_minor = 0 AND residual_classification IS NULL AND review_digest IS NULL AND encrypted_review_reason IS NULL) OR (decision_kind = 'reviewed_residual' AND abs(residual_minor) = 1 AND residual_classification IS NOT NULL AND residual_classification IN ('fee','other') AND (residual_classification <> 'fee' OR residual_minor < 0) AND review_digest IS NOT NULL AND review_digest ~ '^[0-9a-f]{64}$' AND encrypted_review_reason IS NOT NULL AND length(encrypted_review_reason) > 0))");
        DB::unprepared($this->guard(true));
    }

    public function down(): void
    {
        if (DB::table('staged_transfer_reconciliations')->where('decision_kind', 'reviewed_residual')->exists()) {
            throw new \RuntimeException('Reviewed transfer decisions must be preserved; rollback requires review.');
        }
        DB::unprepared($this->guard(false));
        DB::statement('ALTER TABLE staged_transfer_reconciliations DROP CONSTRAINT p2_transfer_review_kind');
        Schema::table('staged_transfer_reconciliations', fn (Blueprint $table) => $table->dropColumn([
            'decision_kind', 'residual_minor', 'residual_classification', 'review_digest', 'encrypted_review_reason',
        ]));
    }

    private function guard(bool $reviewed): string
    {
        $amount = $reviewed ? 'o.amount_minor + i.amount_minor = NEW.residual_minor' : 'o.amount_minor = -i.amount_minor';
        return <<<SQL
CREATE OR REPLACE FUNCTION p2_validate_transfer_pair() RETURNS trigger LANGUAGE plpgsql AS \$\$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM statement_import_rows o
        JOIN statement_imports oi ON oi.id = o.statement_import_id
        JOIN statement_import_rows i ON i.id = NEW.inflow_row_id
        JOIN statement_imports ii ON ii.id = i.statement_import_id
        WHERE o.id = NEW.outflow_row_id
          AND oi.user_id = NEW.user_id AND ii.user_id = NEW.user_id
          AND oi.asset_id <> ii.asset_id
          AND o.amount_minor < 0 AND i.amount_minor > 0 AND {$amount}
          AND oi.currency = ii.currency AND oi.currency_scale = ii.currency_scale
          AND abs(o.booking_date - i.booking_date) <= NEW.window_days
    ) THEN
        RAISE EXCEPTION 'Invalid transfer evidence relationship' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
\$\$;
SQL;
    }
};
