<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payslips', function (Blueprint $table) {
            $table->foreignUuid('financial_document_id')->nullable()->unique()->constrained('financial_documents')->cascadeOnDelete();
            $table->foreignUuid('document_extraction_id')->nullable()->unique()->constrained('document_extractions')->cascadeOnDelete();
            $table->string('payment_kind', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payslips', function (Blueprint $table) {
            $table->dropForeign(['financial_document_id']);
            $table->dropForeign(['document_extraction_id']);
            $table->dropUnique(['financial_document_id']);
            $table->dropUnique(['document_extraction_id']);
            $table->dropColumn(['financial_document_id', 'document_extraction_id', 'payment_kind']);
        });
    }
};
