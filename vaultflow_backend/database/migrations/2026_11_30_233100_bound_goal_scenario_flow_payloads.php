<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL 17 only. Validate existing rows without rewriting or deleting them.
        // If validation fails, the transactional migration rolls back and deployment must stop.
        DB::statement(<<<'SQL'
            ALTER TABLE goal_scenarios
            ADD CONSTRAINT goal_scenarios_flow_payload_bound CHECK (
                CASE
                    WHEN one_time_costs IS NULL THEN TRUE
                    WHEN octet_length(one_time_costs::text) > 65536 THEN FALSE
                    WHEN json_typeof(one_time_costs) <> 'array' THEN FALSE
                    ELSE json_array_length(one_time_costs) <= 128
                END
            ) NOT VALID
            SQL);
        DB::statement('ALTER TABLE goal_scenarios VALIDATE CONSTRAINT goal_scenarios_flow_payload_bound');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE goal_scenarios DROP CONSTRAINT goal_scenarios_flow_payload_bound');
    }
};
