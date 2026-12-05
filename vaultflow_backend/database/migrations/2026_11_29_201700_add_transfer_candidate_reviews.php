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
        DB::statement('ALTER TABLE staged_transfer_reconciliations DROP CONSTRAINT p2_transfer_review_kind');
        DB::statement("ALTER TABLE staged_transfer_reconciliations ADD CONSTRAINT p2_transfer_review_kind CHECK ((decision_kind = 'exact' AND residual_minor = 0 AND residual_classification IS NULL AND review_digest IS NULL AND encrypted_review_reason IS NULL) OR (decision_kind = 'reviewed_residual' AND abs(residual_minor) = 1 AND residual_classification IS NOT NULL AND residual_classification IN ('fee','other') AND (residual_classification <> 'fee' OR residual_minor < 0) AND review_digest IS NOT NULL AND review_digest ~ '^[0-9a-f]{64}$' AND encrypted_review_reason IS NOT NULL AND length(encrypted_review_reason) > 0) OR (decision_kind = 'reviewed_exact' AND residual_minor = 0 AND residual_classification IS NULL AND review_digest IS NOT NULL AND review_digest ~ '^[0-9a-f]{64}$' AND encrypted_review_reason IS NOT NULL AND length(encrypted_review_reason) > 0))");
        Schema::create('staged_transfer_rejections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('outflow_row_id')->constrained('statement_import_rows');
            $table->foreignUuid('inflow_row_id')->constrained('statement_import_rows');
            $table->string('policy_version', 16);
            $table->smallInteger('window_days');
            $table->bigInteger('residual_minor');
            $table->string('review_digest', 64);
            $table->text('encrypted_review_reason');
            $table->timestampTz('decided_at');
            $table->unique(['user_id', 'outflow_row_id', 'inflow_row_id'], 'p2_transfer_rejected_pair');
        });
        DB::statement("ALTER TABLE staged_transfer_rejections ADD CONSTRAINT p2_rejected_pair_bounds CHECK (outflow_row_id <> inflow_row_id AND window_days BETWEEN 0 AND 366 AND residual_minor BETWEEN -1 AND 1 AND review_digest ~ '^[0-9a-f]{64}$' AND length(encrypted_review_reason) > 0)");
        // Same relational identity/amount guard as a reviewed pair.
        DB::statement('CREATE TRIGGER p2_rejected_pair_guard BEFORE INSERT OR UPDATE ON staged_transfer_rejections FOR EACH ROW EXECUTE FUNCTION p2_validate_transfer_pair()');
    }

    public function down(): void
    {
        if (DB::table('staged_transfer_rejections')->exists() || DB::table('staged_transfer_reconciliations')->where('decision_kind', 'reviewed_exact')->exists()) {
            throw new \RuntimeException('Reviewed transfer decisions must be preserved; rollback requires review.');
        }
        Schema::dropIfExists('staged_transfer_rejections');
        DB::statement('ALTER TABLE staged_transfer_reconciliations DROP CONSTRAINT p2_transfer_review_kind');
        DB::statement("ALTER TABLE staged_transfer_reconciliations ADD CONSTRAINT p2_transfer_review_kind CHECK ((decision_kind = 'exact' AND residual_minor = 0 AND residual_classification IS NULL AND review_digest IS NULL AND encrypted_review_reason IS NULL) OR (decision_kind = 'reviewed_residual' AND abs(residual_minor) = 1 AND residual_classification IS NOT NULL AND residual_classification IN ('fee','other') AND (residual_classification <> 'fee' OR residual_minor < 0) AND review_digest IS NOT NULL AND review_digest ~ '^[0-9a-f]{64}$' AND encrypted_review_reason IS NOT NULL AND length(encrypted_review_reason) > 0))");
    }
};
