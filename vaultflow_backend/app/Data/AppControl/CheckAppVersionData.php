<?php

namespace App\Data\AppControl;

use Spatie\LaravelData\Data;

class CheckAppVersionData extends Data
{
    public function __construct(
        public string $app_version,
        public string $platform,
    ) {}
}
