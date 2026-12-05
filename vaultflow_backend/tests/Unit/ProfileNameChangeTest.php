<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Profile\ProfileNameChange;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProfileNameChangeTest extends TestCase
{
    public function test_name_only_preserves_valid_unicode_and_exact_boundary(): void
    {
        foreach (['Person X', 'Élodie Test', str_repeat('界', 255)] as $name) {
            self::assertSame($name, ProfileNameChange::fromAttributes(['name' => $name])->name);
        }
    }

    public function test_unexpected_and_security_sensitive_fields_are_rejected(): void
    {
        foreach (['id', 'owner_id', 'user_id', 'role', 'tier', 'email', 'password',
            'email_verified_at', 'two_factor_enabled', 'insights_digest_enabled',
            'avatar_url', 'remember_token', 'revision'] as $field) {
            $this->assertRejected(['name' => 'Person X', $field => true]);
        }
        $this->assertRejected([]);
        $this->assertRejected(['Name' => 'Person X']);
        $this->assertRejected([0 => 'Person X']);
    }

    public function test_invalid_name_shapes_and_bounds_are_rejected(): void
    {
        foreach ([null, false, 1, [], '', ' ', " Person X", "Person X ",
            "Person\nX", "Person\0X", "\xFF", "\u{00A0}", "\u{200B}",
            str_repeat('界', 256), str_repeat('a', 1021)] as $name) {
            $this->assertRejected(['name' => $name]);
        }
    }

    private function assertRejected(array $attributes): void
    {
        try {
            ProfileNameChange::fromAttributes($attributes);
            self::fail('Invalid profile candidate accepted.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Invalid profile attributes.', $exception->getMessage());
        }
    }
}
