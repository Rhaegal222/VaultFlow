<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\AIProviderInterface;
use App\Contracts\NotificationProviderInterface;
use App\Data\AI\SmartCaptureInputData;
use App\Events\TransactionCreatedEvent;
use App\Listeners\SendTransactionPushNotification;
use App\Models\User;
use App\Services\AI\SmartCaptureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PlatformSafetyHoldTest extends TestCase
{
    use RefreshDatabase;

    public function test_consented_capture_is_held_without_provider_posting_or_broadcast(): void
    {
        $provider = \Mockery::mock(AIProviderInterface::class);
        $provider->shouldNotReceive('chat');
        $this->app->instance(AIProviderInterface::class, $provider);
        Event::fake([TransactionCreatedEvent::class]);
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $this->postJson('/api/v1/smart-capture', [
            'text' => 'Synthetic observation only',
            'authorize_ai_processing' => true,
        ])->assertStatus(503)->assertJsonPath('success', false)
            ->assertJsonPath('errors.code', SmartCaptureService::HOLD_CODE)
            ->assertHeader('Pragma', 'no-cache')->assertDontSee('Synthetic observation only');
        $held = app(SmartCaptureService::class)->process($owner, new SmartCaptureInputData('Synthetic observation only'));
        self::assertFalse($held['success']);
        $this->assertDatabaseCount('transactions', 0);
        Event::assertNotDispatched(TransactionCreatedEvent::class);
    }

    public function test_legacy_queued_notifications_cannot_call_even_a_bound_provider(): void
    {
        $provider = \Mockery::mock(NotificationProviderInterface::class);
        $provider->shouldNotReceive('sendPush');
        $owner = User::factory()->create();
        $event = new TransactionCreatedEvent($owner->id, [
            'amount' => 12, 'category' => 'Synthetic marker',
            'nested' => ['private' => 'Synthetic private marker'],
        ], 'smart_capture');
        (new SendTransactionPushNotification($provider))->handle($event);
        (new SendTransactionPushNotification($provider))->handle(new TransactionCreatedEvent($owner->id, [], 'other'));
    }

    public function test_transport_is_held_even_if_invoked_directly_with_nested_metadata(): void
    {
        Http::fake();
        Log::spy();
        self::assertFalse(app(NotificationProviderInterface::class)->sendPush(
            'Synthetic title', 'Synthetic body', 'synthetic-not-a-credential', ['nested' => ['private' => 'Synthetic marker']],
        ));
        Http::assertNothingSent();
        Log::shouldNotHaveReceived('error');
        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
    }
}
