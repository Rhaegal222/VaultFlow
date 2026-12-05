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
        Schema::create('fx_evidence_streams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('source_id');
            $table->string('base_currency', 3);
            $table->string('quote_currency', 3);
            $table->date('effective_on');
            $table->unique(['user_id', 'source_id', 'base_currency', 'quote_currency', 'effective_on'], 'p2_fx_stream_key');
        });
        DB::statement("ALTER TABLE fx_evidence_streams ADD CONSTRAINT p2_fx_pair CHECK (base_currency ~ '^[A-Z]{3}$' AND quote_currency ~ '^[A-Z]{3}$' AND base_currency <> quote_currency)");
        Schema::create('fx_evidence_revisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stream_id')->constrained('fx_evidence_streams')->cascadeOnDelete();
            $table->integer('version');
            $table->string('rate', 49)->nullable();
            $table->string('state', 16);
            $table->timestampTz('known_at', 6);
            $table->string('payload_digest', 64);
            $table->text('encrypted_reason');
            $table->unique(['stream_id', 'version'], 'p2_fx_revision_version');
        });
        DB::statement("ALTER TABLE fx_evidence_revisions ADD CONSTRAINT p2_fx_revision CHECK (version > 0 AND state IN ('recorded','withdrawn') AND (state <> 'withdrawn' OR rate IS NULL) AND (rate IS NULL OR (rate ~ '^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$' AND rate::numeric > 0)))");
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_evidence_revisions');
        Schema::dropIfExists('fx_evidence_streams');
    }
};
