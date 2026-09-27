<?php

declare(strict_types=1);

namespace App\Data\Payslips;

use Spatie\LaravelData\Data;

/**
 * DTO for the user's payslip anomaly-detection settings (target net,
 * deviation/shortfall thresholds).
 */
class PayslipSettingsData extends Data
{
    public function __construct(
        public ?float $target_net_amount = null,
        public ?float $deviation_threshold_percent = null,
        public ?float $shortfall_threshold_percent = null,
    ) {}
}
