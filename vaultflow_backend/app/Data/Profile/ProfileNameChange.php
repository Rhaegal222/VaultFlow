<?php

declare(strict_types=1);

namespace App\Data\Profile;

use InvalidArgumentException;

/**
 * Inert, name-only profile change candidate. Not an authorization grant.
 * The future application must derive owner and enforce current session and revision.
 */
final readonly class ProfileNameChange
{
    private function __construct(public string $name) {}

    /** @param array<array-key, mixed> $attributes */
    public static function fromAttributes(array $attributes): self
    {
        if (array_keys($attributes) !== ['name'] || !is_string($attributes['name'])) {
            throw new InvalidArgumentException('Invalid profile attributes.');
        }

        $name = $attributes['name'];
        // Bound bytes before Unicode validation; users.name is varchar(255).
        if (strlen($name) > 1020
            || preg_match('/\A[^\p{Cc}]{1,255}\z/u', $name) !== 1
            || preg_match('/\A[\p{Z}\s]|[\p{Z}\s]\z/u', $name) !== 0
            || preg_match('/[^\p{Z}\p{C}\s]/u', $name) !== 1) {
            throw new InvalidArgumentException('Invalid profile attributes.');
        }

        return new self($name);
    }
}
