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
        Schema::create('salary_employments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('employer_id');
            $table->timestampTz('declared_at');
            $table->unique(['user_id', 'id'], 'p2_salary_employment_owner');
        });
        Schema::create('salary_obligations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('employment_id');
            $table->date('competence_month');
            $table->string('payment_kind', 24);
            $table->foreign(['user_id', 'employment_id'], 'p2_salary_owned_employment')->references(['user_id', 'id'])->on('salary_employments');
            $table->unique(['employment_id', 'competence_month', 'payment_kind'], 'p2_salary_obligation_key');
        });
        DB::statement("ALTER TABLE salary_obligations ADD CONSTRAINT p2_salary_month_kind CHECK (EXTRACT(DAY FROM competence_month) = 1 AND payment_kind IN ('regular','thirteenth','fourteenth','adjustment'))");
        Schema::create('salary_obligation_revisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('salary_obligation_id')->constrained('salary_obligations')->cascadeOnDelete();
            $table->integer('version');
            $table->bigInteger('expected_net_minor')->nullable();
            $table->date('due_date')->nullable();
            $table->date('effective_on');
            $table->timestampTz('known_at');
            $table->string('payload_digest', 64);
            $table->text('encrypted_reason');
            $table->unique(['salary_obligation_id', 'version'], 'p2_salary_revision_version');
        });
        DB::statement('ALTER TABLE salary_obligation_revisions ADD CONSTRAINT p2_salary_revision_bounds CHECK (version > 0 AND (expected_net_minor IS NULL OR expected_net_minor BETWEEN 0 AND 999999999999))');
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_obligation_revisions');
        Schema::dropIfExists('salary_obligations');
        Schema::dropIfExists('salary_employments');
    }
};
