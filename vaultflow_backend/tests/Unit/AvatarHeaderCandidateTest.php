<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Profile\AvatarHeaderCandidate;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AvatarHeaderCandidateTest extends TestCase
{
    private function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.hash('crc32b', $type.$data, true);
    }

    private function png(int $width = 1, int $height = 1): string
    {
        // Only the 1x1 fixture has a matching complete raster. Other dimensions
        // exercise header admission, not image decoding.
        return "\x89PNG\r\n\x1a\n"
            .$this->chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$this->chunk('IDAT', gzcompress("\x00\x00\x00\x00"))
            .$this->chunk('IEND', '');
    }

    public function test_header_candidate_has_no_publication_authority(): void
    {
        $bytes = $this->png();
        $candidate = AvatarHeaderCandidate::inspect($bytes);
        self::assertSame('image/png', $candidate->mime);
        self::assertSame(1, $candidate->width);
        self::assertSame(1, $candidate->height);
        self::assertSame(strlen($bytes), $candidate->sizeBytes);
        self::assertFalse($candidate->publishable());
    }

    public function test_header_only_cannot_certify_raster_or_trailing_content(): void
    {
        foreach ([$this->png(1024, 1024), $this->png()."synthetic trailing content"] as $bytes) {
            self::assertFalse(AvatarHeaderCandidate::inspect($bytes)->publishable());
        }
    }

    public function test_empty_unsupported_oversized_and_out_of_bound_inputs_are_denied(): void
    {
        foreach (['', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', '%PDF-1.7',
            str_repeat('x', 2 * 1024 * 1024 + 1), $this->png(1025, 1),
            $this->png(1, 1025), $this->png(0, 1), "\x89PNG\r\n\x1a\n"] as $bytes) {
            try {
                AvatarHeaderCandidate::inspect($bytes);
                self::fail('Invalid avatar header accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid avatar candidate.', $exception->getMessage());
            }
        }
    }
}
