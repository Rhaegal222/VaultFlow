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
        Schema::create('observation_streams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('asset_id');
            $table->uuid('source_id');
            $table->string('metric', 32);
            $table->string('provenance', 16);
            $table->string('unit', 16);
            $table->string('currency', 3)->nullable();
            $table->date('effective_on');
            $table->foreign(['user_id', 'asset_id'], 'p2_observation_owned_asset')->references(['user_id', 'id'])->on('assets');
            $table->unique(['user_id', 'asset_id', 'metric', 'source_id', 'effective_on'], 'p2_observation_stream_key');
        });
        DB::statement("ALTER TABLE observation_streams ADD CONSTRAINT p2_observation_stream_type CHECK (provenance IN ('manual','estimate') AND ((metric = 'quantity' AND unit = 'units' AND currency IS NULL) OR (metric IN ('cash_balance','quote') AND unit = 'money' AND currency IS NOT NULL AND currency ~ '^[A-Z]{3}$')))");
        Schema::create('observation_revisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stream_id')->constrained('observation_streams')->cascadeOnDelete();
            $table->integer('version');
            $table->string('exact_value', 50)->nullable();
            $table->string('state', 16);
            $table->timestampTz('known_at', 6);
            $table->string('payload_digest', 64);
            $table->text('encrypted_reason');
            $table->unique(['stream_id', 'version'], 'p2_observation_revision_version');
            $table->index(['stream_id', 'known_at']);
        });
        DB::statement("ALTER TABLE observation_revisions ADD CONSTRAINT p2_observation_revision_bounds CHECK (version > 0 AND state IN ('recorded','withdrawn') AND (state <> 'withdrawn' OR exact_value IS NULL) AND (exact_value IS NULL OR exact_value ~ '^-?(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('observation_revisions');
        Schema::dropIfExists('observation_streams');
    }
};
