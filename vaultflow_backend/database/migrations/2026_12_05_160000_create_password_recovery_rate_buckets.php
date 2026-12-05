<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('password_recovery_rate_buckets', function (Blueprint $table): void {
            $table->string('bucket', 64)->primary();
            $table->unsignedInteger('attempts');
            $table->bigInteger('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_recovery_rate_buckets');
    }
};
