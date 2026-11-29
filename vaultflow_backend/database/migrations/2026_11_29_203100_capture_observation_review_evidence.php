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
        foreach (['observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->text('evidence_snapshot')->nullable();
                $t->string('evidence_snapshot_digest', 64)->nullable();
            });
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT p2_observation_snapshot_shape CHECK ((evidence_snapshot IS NULL AND evidence_snapshot_digest IS NULL) OR (evidence_snapshot IS NOT NULL AND length(evidence_snapshot) > 0 AND evidence_snapshot_digest IS NOT NULL AND evidence_snapshot_digest ~ '^[0-9a-f]{64}$'))");
        }
        // The existing history triggers already refuse any UPDATE, including these columns.
    }

    public function down(): void
    {
        foreach (['observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            if (DB::table($table)->whereNotNull('evidence_snapshot')->exists()) {
                throw new \RuntimeException('Observation review evidence requires review before rollback.');
            }
        }
        foreach (['observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT p2_observation_snapshot_shape");
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['evidence_snapshot', 'evidence_snapshot_digest']));
        }
    }
};
