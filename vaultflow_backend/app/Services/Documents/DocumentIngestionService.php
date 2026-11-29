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
