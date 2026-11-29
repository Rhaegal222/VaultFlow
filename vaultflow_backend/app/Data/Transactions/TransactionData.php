<?php

namespace App\Data\Transactions;

use Spatie\LaravelData\Data;

class TransactionData extends Data
{
    public function __construct(
        public string $date,
        public ?string $value_date,
        public float $amount,
        public string $type,
        public string $description,
        public ?string $category_id,
        public ?string $from_asset_id,
        public ?string $to_asset_id,
        public bool $is_reconciled = false,
        public ?string $import_source = 'MANUAL',
        public ?string $import_ref = null,
        public ?string $notes = null,
        public ?string $currency = null,
    ) {}
}
