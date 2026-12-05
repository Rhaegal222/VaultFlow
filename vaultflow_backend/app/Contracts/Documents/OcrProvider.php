<?php
declare(strict_types=1);

namespace App\Contracts\Documents;

use App\Data\Documents\OcrPage;

interface OcrProvider
{
    public function id(): string;

    /** A provider must not receive documents without the appropriate authorization. */
    public function isLocal(): bool;

    public function recognize(string $imageBytes): OcrPage;
}
