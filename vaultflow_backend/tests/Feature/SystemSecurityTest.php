<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_configuration_is_not_public(): void
    {
        $this->getJson('/api/v1/system/debug-db')->assertNotFound();
    }

    public function test_clients_cannot_mutate_release_configuration(): void
    {
        $this->postJson('/api/v1/system/version/update', [
            'platform' => 'android', 'app_version' => '999.0.0',
        ])->assertNotFound();
    }
}
