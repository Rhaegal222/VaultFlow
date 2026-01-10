<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_configs', function (Blueprint $table) {
            $table->id();
            $table->string('platform'); // 'ios' or 'android'
            $table->string('current_version'); // Es: '2.1.0'
            $table->string('min_version'); // La versione minima sotto la quale scatta il blocco
            $table->boolean('force_update')->default(false); // Se true, l'utente non può chiudere il banner
            $table->string('store_url'); // Link allo store
            $table->text('message_it')->nullable(); // Messaggio personalizzato in italiano
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_configs');
    }
};
