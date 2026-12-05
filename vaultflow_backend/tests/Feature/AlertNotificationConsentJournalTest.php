<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alerts\AlertNotificationConsentJournal;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class AlertNotificationConsentJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicit_owner_and_device_consent_are_separate_and_versioned(): void
    {
        $owner = User::factory()->create();
        $sessions = app(DeviceSessionService::class);
        $a = $sessions->issue($owner, 'Synthetic consent A');
        $b = $sessions->issue($owner, 'Synthetic consent B');
        $journal = app(AlertNotificationConsentJournal::class);
        $owner->withAccessToken(PersonalAccessToken::findToken($a['access_token']));
        $initial = $journal->snapshot($owner, $a['access_token']);
        self::assertFalse($initial['owner_opted_in']);
        self::assertFalse($initial['device_opted_in']);
        self::assertNull($initial['owner_revision']);
        $journal->record($owner, $a['access_token'], 'owner', true);
        $both = $journal->record($owner, $a['access_token'], 'device', true);
        self::assertTrue($both['owner_opted_in']);
        self::assertTrue($both['device_opted_in']);
        self::assertFalse($both['notification_authority']);
        self::assertSame($both, $journal->record($owner, $a['access_token'], 'device', true));
        $off = $journal->record($owner, $a['access_token'], 'device', false);
        self::assertFalse($off['device_opted_in']);
        self::assertSame(2, $off['device_revision']);
        $again = $journal->record($owner, $a['access_token'], 'device', true);
        self::assertSame(3, $again['device_revision']);
        self::assertNotSame($both['device_revision'], $again['device_revision']);
        $owner->withAccessToken(PersonalAccessToken::findToken($b['access_token']));
        $otherDevice = $journal->snapshot($owner, $b['access_token']);
        self::assertTrue($otherDevice['owner_opted_in']);
        self::assertFalse($otherDevice['device_opted_in']);
        self::assertNull($otherDevice['device_revision']);
        $ownerOff = $journal->record($owner, $b['access_token'], 'owner', false);
        self::assertSame(2, $ownerOff['owner_revision']);
        self::assertFalse($ownerOff['owner_opted_in']);
        $this->assertDatabaseCount('alert_owner_notification_consents', 2);
        $this->assertDatabaseCount('alert_device_notification_consents', 3);
    }

    public function test_foreign_and_revoked_device_proof_cannot_change_consent(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $sessions = app(DeviceSessionService::class);
        $pair = $sessions->issue($owner, 'Synthetic device');
        $token = PersonalAccessToken::findToken($pair['access_token']);
        $journal = app(AlertNotificationConsentJournal::class);
        try {
            $journal->record($other->withAccessToken($token), $pair['access_token'], 'device', true);
            self::fail('Foreign device consent accepted.');
        } catch (AuthenticationException) {
            $this->assertDatabaseCount('alert_device_notification_consents', 0);
        }
        $owner->withAccessToken($token);
        $journal->record($owner, $pair['access_token'], 'device', true);
        $sessions->revokeCurrentFamily($owner);
        try {
            $journal->record($owner, $pair['access_token'], 'device', false);
            self::fail('Revoked device consent accepted.');
        } catch (AuthenticationException) {
            $this->assertDatabaseCount('alert_device_notification_consents', 1);
            self::assertTrue(DB::table('alert_device_notification_consents')->value('opted_in'));
        }
    }
}
