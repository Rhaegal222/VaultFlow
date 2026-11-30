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
        Schema::table('device_session_credentials', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('generation')->nullable();
            $table->string('tokenable_type')->nullable();
            $table->text('token_abilities')->nullable();
        });
        // Existing candidate records must satisfy the new constraints; no inferred ownership repair.
        DB::statement('UPDATE device_session_credentials c SET user_id = s.user_id, generation = s.generation, tokenable_type = t.tokenable_type, token_abilities = t.abilities FROM device_sessions s, personal_access_tokens t WHERE s.id = c.session_id AND t.id = c.token_id');
        DB::statement('ALTER TABLE device_session_credentials ALTER COLUMN user_id SET NOT NULL, ALTER COLUMN generation SET NOT NULL, ALTER COLUMN tokenable_type SET NOT NULL, ALTER COLUMN token_abilities SET NOT NULL');
        DB::statement('ALTER TABLE device_sessions ADD CONSTRAINT device_session_owner_generation_unique UNIQUE (id, user_id, generation)');
        DB::statement('ALTER TABLE personal_access_tokens ADD CONSTRAINT device_token_owner_abilities_unique UNIQUE (id, tokenable_type, tokenable_id, abilities)');
        DB::statement('ALTER TABLE device_session_credentials ADD CONSTRAINT device_credential_family_fk FOREIGN KEY (session_id, user_id, generation) REFERENCES device_sessions (id, user_id, generation) ON DELETE CASCADE');
        DB::statement('ALTER TABLE device_session_credentials ADD CONSTRAINT device_credential_token_fk FOREIGN KEY (token_id, tokenable_type, user_id, token_abilities) REFERENCES personal_access_tokens (id, tokenable_type, tokenable_id, abilities) ON DELETE CASCADE');
        $type = DB::getPdo()->quote((new \App\Models\User)->getMorphClass());
        DB::statement("ALTER TABLE device_session_credentials ADD CONSTRAINT device_credential_exact_role CHECK (tokenable_type = $type AND ((role = 'access' AND token_abilities::jsonb = '[\"*\"]'::jsonb) OR (role = 'refresh' AND token_abilities::jsonb = '[\"issue-access-token\"]'::jsonb)))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE device_session_credentials DROP CONSTRAINT device_credential_exact_role, DROP CONSTRAINT device_credential_token_fk, DROP CONSTRAINT device_credential_family_fk');
        DB::statement('ALTER TABLE personal_access_tokens DROP CONSTRAINT device_token_owner_abilities_unique');
        DB::statement('ALTER TABLE device_sessions DROP CONSTRAINT device_session_owner_generation_unique');
        Schema::table('device_session_credentials', function (Blueprint $table): void {
            $table->dropColumn(['user_id', 'generation', 'tokenable_type', 'token_abilities']);
        });
    }
};
