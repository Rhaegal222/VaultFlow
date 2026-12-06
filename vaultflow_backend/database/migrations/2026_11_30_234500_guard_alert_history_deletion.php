<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Removing a resolution would make an old intent eligible again.
        // Fail closed until retention and account deletion are reviewed.
        DB::unprepared(<<<'SQL'
CREATE TRIGGER alert_incident_delete_guard BEFORE DELETE ON alert_incident_evaluations
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
CREATE TRIGGER alert_outbox_delete_guard BEFORE DELETE ON alert_held_outbox
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('alert_incident_evaluations')->exists()
            || DB::table('alert_held_outbox')->exists()) {
            throw new RuntimeException('Alert history retention requires review before rollback.');
        }

        DB::statement('DROP TRIGGER IF EXISTS alert_incident_delete_guard ON alert_incident_evaluations');
        DB::statement('DROP TRIGGER IF EXISTS alert_outbox_delete_guard ON alert_held_outbox');
    }
};
