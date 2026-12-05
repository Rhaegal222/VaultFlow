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
        Schema::table('salary_obligations', fn (Blueprint $table) => $table->unique(['user_id', 'id'], 'p2_salary_owner_obligation'));
        Schema::create('salary_payroll_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('obligation_id');
            $table->uuid('financial_document_id');
            $table->uuid('document_extraction_id')->unique();
            $table->integer('version');
            $table->bigInteger('net_minor');
            $table->string('declared_currency', 3);
            $table->timestampTz('linked_at');
            $table->string('payload_digest', 64);
            $table->text('encrypted_review');
            $table->foreign(['user_id', 'obligation_id'], 'p2_payroll_owned_obligation')->references(['user_id', 'id'])->on('salary_obligations');
            $table->foreign(['user_id', 'financial_document_id'], 'p2_payroll_owned_document')->references(['user_id', 'id'])->on('financial_documents');
            $table->foreign(['financial_document_id', 'document_extraction_id'], 'p2_payroll_document_extraction')->references(['financial_document_id', 'id'])->on('document_extractions');
            $table->unique(['obligation_id', 'version'], 'p2_payroll_link_version');
        });
        DB::statement("ALTER TABLE salary_payroll_links ADD CONSTRAINT p2_payroll_link_bounds CHECK (version > 0 AND net_minor BETWEEN 0 AND 999999999999 AND declared_currency = 'EUR')");
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_payroll_links');
        Schema::table('salary_obligations', fn (Blueprint $table) => $table->dropUnique('p2_salary_owner_obligation'));
    }
};
