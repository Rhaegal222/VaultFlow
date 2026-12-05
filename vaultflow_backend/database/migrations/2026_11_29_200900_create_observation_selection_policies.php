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
        Schema::create('observation_selection_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 32);
            $table->integer('version');
            $table->integer('manual_rank');
            $table->integer('estimate_rank');
            $table->integer('max_age_days');
            $table->boolean('fresh_first');
            $table->timestampTz('known_at', 6);
            $table->string('payload_digest', 64);
            $table->text('encrypted_reason');
            $table->unique(['user_id', 'metric', 'version'], 'p2_observation_policy_version');
        });
        DB::statement("ALTER TABLE observation_selection_policies ADD CONSTRAINT p2_observation_policy_bounds CHECK (metric IN ('cash_balance','quantity','quote') AND version > 0 AND manual_rank BETWEEN 0 AND 100 AND estimate_rank BETWEEN 0 AND 100 AND max_age_days BETWEEN 0 AND 36500)");
    }

    public function down(): void
    {
        Schema::dropIfExists('observation_selection_policies');
    }
};
