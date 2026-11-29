<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class DocumentIngestionService
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private const MIME_TYPES = [
        'application/pdf', 'text/plain', 'text/csv',
        'image/png', 'image/jpeg',
    ];

    public function ingest(User $owner, UploadedFile $file): FinancialDocument
    {
        if (! $owner->exists || ! $file->isValid()) {
            throw ValidationException::withMessages(['document' => 'Invalid upload.']);
        }

        $path = $file->getRealPath();
        $size = $file->getSize();

        if ($path === false || $size === false || $size < 1 || $size > self::MAX_BYTES) {
            throw ValidationException::withMessages(['document' => 'Invalid document size.']);
        }

        $content = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if ($content === false || strlen($content) !== $size) {
            throw ValidationException::withMessages(['document' => 'Unreadable document.']);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
        if (! in_array($mime, self::MIME_TYPES, true)) {
            throw ValidationException::withMessages(['document' => 'Unsupported document format.']);
        }

        // Apply format-specific bounds before persisting bytes. PDF structural
        // validation belongs to the isolated extraction stage.
        if (in_array($mime, ['text/plain', 'text/csv'], true)
            && (strlen($content) > 1024 * 1024 || ! mb_check_encoding($content, 'UTF-8')
                || str_contains($content, "\0") || trim($content) === '')) {
            throw ValidationException::withMessages(['document' => 'Invalid text document.']);
        }
        if (in_array($mime, ['image/png', 'image/jpeg'], true)) {
            $image = @getimagesizefromstring($content);
            if ($image === false || ! in_array($image[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)
                || $image[0] < 1 || $image[1] < 1 || $image[0] > 6000 || $image[1] > 6000
                || $image[0] * $image[1] > 16000000) {
                throw ValidationException::withMessages(['document' => 'Invalid image dimensions or format.']);
            }
        }
        if ($mime === 'application/pdf' && ! str_starts_with($content, '%PDF-')) {
            throw ValidationException::withMessages(['document' => 'Invalid PDF header.']);
        }

        // Database uniqueness plus createOrFirst handles concurrent identical uploads.
        // Store encrypted base64 to preserve arbitrary binary bytes without lossy encoding.
        // Registry only: no parsing, provider calls or financial posting.
        return FinancialDocument::query()->createOrFirst(
            ['user_id' => $owner->getKey(), 'content_hash' => hash('sha256', $content)],
            [
                'size_bytes' => $size,
                'mime_type' => $mime,
                'source' => 'upload',
                'encrypted_content' => base64_encode($content),
            ],
        )->refresh();
    }
}
