<?php

declare(strict_types=1);

namespace App\Data\Profile;

use InvalidArgumentException;

/** Bounded header inspection only; not a decoded, sanitized or publishable avatar. */
final readonly class AvatarHeaderCandidate
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_EDGE = 1024;

    private function __construct(
        public string $mime,
        public int $width,
        public int $height,
        public int $sizeBytes,
    ) {}

    public static function inspect(string $bytes): self
    {
        $size = strlen($bytes);
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Invalid avatar candidate.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $expectedType = match ($mime) {
            'image/png' => IMAGETYPE_PNG,
            'image/jpeg' => IMAGETYPE_JPEG,
            default => throw new InvalidArgumentException('Invalid avatar candidate.'),
        };

        $image = @getimagesizefromstring($bytes);
        if ($image === false || $image[2] !== $expectedType
            || $image[0] < 1 || $image[1] < 1
            || $image[0] > self::MAX_EDGE || $image[1] > self::MAX_EDGE) {
            throw new InvalidArgumentException('Invalid avatar candidate.');
        }

        return new self($mime, $image[0], $image[1], $size);
    }

    public function publishable(): bool
    {
        return false;
    }
}
