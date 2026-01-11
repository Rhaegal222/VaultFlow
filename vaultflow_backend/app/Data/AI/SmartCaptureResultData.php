<?php

namespace App\Data\AI;

use Spatie\LaravelData\Data;

/**
 * DTO for SmartCapture parsed result.
 */
class SmartCaptureResultData extends Data
{
    public function __construct(
        public float $amount,
        public string $category,
        public ?string $paymentMethod = null,
        public ?string $date = null,
        public ?string $description = null,
        public string $type = 'expense',
        public float $confidence = 1.0,
    ) {}

    /**
     * Create from AI JSON response.
     */
    public static function fromAIResponse(array $data): self
    {
        return new self(
            amount: (float) ($data['amount'] ?? 0),
            category: $data['category'] ?? 'Altro',
            paymentMethod: $data['payment_method'] ?? $data['paymentMethod'] ?? null,
            date: $data['date'] ?? now()->toDateString(),
            description: $data['description'] ?? null,
            type: $data['type'] ?? 'expense',
            confidence: (float) ($data['confidence'] ?? 1.0),
        );
    }
}
