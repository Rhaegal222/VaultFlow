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
        Schema::table('observation_selection_policies', fn (Blueprint $table) => $table->unique(['user_id', 'id'], 'p2_observation_owned_policy'));
        foreach (['observation_selection_pins', 'observation_discrepancy_reviews'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->uuid('id')->primary();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->uuid('asset_id');
                $table->uuid('policy_id');
                $table->string('metric', 32);
                $table->string('currency_key', 3);
                $table->timestampTz('known_at', 6);
                $table->string('payload_digest', 64);
                $table->text('encrypted_reason');
                $prefix = $name === 'observation_selection_pins' ? 'p2_pin' : 'p2_disc';
                $table->foreign(['user_id', 'asset_id'], $prefix.'_asset')->references(['user_id', 'id'])->on('assets');
                $table->foreign(['user_id', 'policy_id'], $prefix.'_policy')->references(['user_id', 'id'])->on('observation_selection_policies');
                if ($name === 'observation_selection_pins') {
                    $table->foreignUuid('revision_id')->constrained('observation_revisions');
                    $table->integer('version');
                    $table->date('valid_from');
                    $table->date('valid_through');
                    $table->unique(['user_id', 'asset_id', 'policy_id', 'metric', 'currency_key', 'version'], 'p2_pin_version');
                } else {
                    $table->foreignUuid('revision_a')->constrained('observation_revisions');
                    $table->foreignUuid('revision_b')->constrained('observation_revisions');
                    $table->unique(['user_id', 'asset_id', 'policy_id', 'metric', 'currency_key', 'revision_a', 'revision_b'], 'p2_disc_pair');
                }
            });
        }
        DB::statement('ALTER TABLE observation_selection_pins ADD CONSTRAINT p2_pin_bounds CHECK (version > 0 AND valid_from <= valid_through)');
        DB::statement('ALTER TABLE observation_discrepancy_reviews ADD CONSTRAINT p2_disc_order CHECK (revision_a < revision_b)');
    }

    public function down(): void
    {
        Schema::dropIfExists('observation_discrepancy_reviews');
        Schema::dropIfExists('observation_selection_pins');
        Schema::table('observation_selection_policies', fn (Blueprint $table) => $table->dropUnique('p2_observation_owned_policy'));
    }
};
