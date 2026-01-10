<?php

namespace App\Data\AppControl;

use Spatie\LaravelData\Data;

class UpdateAppVersionData extends Data
{
    public function __construct(
        public string $app_version,
        public string $platform,
    ) {}
}
