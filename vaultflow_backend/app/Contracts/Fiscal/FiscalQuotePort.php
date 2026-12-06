<?php

declare(strict_types=1);

namespace App\Contracts\Fiscal;

use App\Data\Fiscal\FiscalQuote;
use App\Data\Fiscal\FiscalResult;

interface FiscalQuotePort
{
    public function evaluate(FiscalQuote $quote): FiscalResult;
}
