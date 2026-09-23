<?php

namespace App\Data\Assets;

use Spatie\LaravelData\Data;

class AssetData extends Data
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $tracking_enabled = true,
        public float $balance = 0.0,
        public ?array $interest_config = null,
        public ?array $crypto_config = null,
    ) {}
}
