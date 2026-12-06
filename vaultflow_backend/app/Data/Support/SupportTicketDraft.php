<?php

declare(strict_types=1);

namespace App\Data\Support;

use InvalidArgumentException;

/** Inert ticket creation input; ownership and persistence are server concerns. */
final readonly class SupportTicketDraft
{
    private function __construct(
        public string $subject,
        public string $message,
    ) {}

    /** @param array<array-key, mixed> $attributes */
    public static function fromAttributes(array $attributes): self
    {
        if (count($attributes) !== 2
            || ! array_key_exists('subject', $attributes)
            || ! array_key_exists('message', $attributes)
            || ! self::validText($attributes['subject'], 160, false)
            || ! self::validText($attributes['message'], 4000, true)) {
            throw new InvalidArgumentException('Invalid support ticket draft.');
        }

        return new self($attributes['subject'], $attributes['message']);
    }

    private static function validText(mixed $value, int $maxCharacters, bool $multiline): bool
    {
        if (! is_string($value) || strlen($value) > $maxCharacters * 4
            || ! mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value, 'UTF-8') > $maxCharacters) {
            return false;
        }

        // Permit LF only in message bodies. Reject all other control characters.
        $controlCheck = $multiline ? str_replace("\n", '', $value) : $value;

        return preg_match('/\p{Cc}/u', $controlCheck) === 0
            && preg_match('/[^\p{Z}\p{C}\s]/u', $value) === 1;
    }
}
