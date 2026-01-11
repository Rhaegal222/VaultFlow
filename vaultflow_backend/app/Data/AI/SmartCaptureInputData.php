<?php

namespace App\Data\AI;

use Spatie\LaravelData\Data;

/**
 * DTO for SmartCapture input.
 */
class SmartCaptureInputData extends Data
{
    public function __construct(
        public string $text,
        public ?string $language = 'it',
    ) {}
}
