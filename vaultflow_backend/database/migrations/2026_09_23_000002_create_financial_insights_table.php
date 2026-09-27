<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public financial insights collected from official feeds and summarized
     * by an LLM. Read-only for the frontend: nothing here ever auto-updates
     * protocol data like tax_brackets — a human reviews and applies changes
     * manually if warranted.
     */
    public function up(): void
    {
        Schema::create('financial_insights', function (Blueprint $table) {
            $table->id();
            $table->string('source_name');
            $table->string('source_url', 2048);
            $table->string('source_url_hash', 64)->unique();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->enum('category', ['NORMATIVA', 'STRATEGIA', 'AGEVOLAZIONE', 'TASSAZIONE', 'ALTRO'])
                ->default('ALTRO');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['category', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_insights');
    }
};
