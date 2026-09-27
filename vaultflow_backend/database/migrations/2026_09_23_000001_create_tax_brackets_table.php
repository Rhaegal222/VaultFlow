<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public tax-bracket reference data (e.g. Italian IRPEF brackets).
     * Contains no user data — served to every client regardless of account.
     */
    public function up(): void
    {
        Schema::create('tax_brackets', function (Blueprint $table) {
            $table->id();
            $table->string('country', 2)->index();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedInteger('min_income');
            $table->unsignedInteger('max_income')->nullable();
            $table->decimal('rate', 5, 4);
            $table->unsignedInteger('base_tax')->default(0);
            $table->unsignedTinyInteger('bracket_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_brackets');
    }
};
