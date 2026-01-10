<?php

namespace App\Data\Auth;

use Spatie\LaravelData\Data;

class TwoFactorData extends Data
{
    public function __construct(
        public string $code,
    ) {}
}
