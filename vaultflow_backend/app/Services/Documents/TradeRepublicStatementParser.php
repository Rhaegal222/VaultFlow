<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StatementMovement;
use App\Enums\FinancialDocumentType;
use InvalidArgumentException;

final class TradeRepublicStatementParser extends DelimitedStatementParser
{
    public function id(): string { return 'trade_republic_delimited'; }
    public function type(): FinancialDocumentType { return FinancialDocumentType::BrokerStatement; }
    protected function institution(): string { return 'Trade Republic'; }
    protected function separator(): string { return '.'; }

    protected function movement(array $columns, int $page, int $row): StatementMovement
    {
        if (count($columns) !== 7) {
            throw new InvalidArgumentException('Unsupported broker row.');
        }
        [$date, $kind, $description, $amount, $balance, $instrument, $quantity] = $columns;
        $allowed = ['transfer', 'card_payment', 'interest', 'dividend', 'buy', 'sell', 'savings_plan', 'tax', 'refund'];
        if (! in_array($kind, $allowed, true)) {
            throw new InvalidArgumentException('Unknown broker movement kind.');
        }
        $signed = $this->money($amount);
        $trade = in_array($kind, ['buy', 'sell', 'savings_plan'], true);
        if ($trade && (! preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $instrument)
            || ! preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,12})?$/D', $quantity)
            || ! preg_match('/[1-9]/', $quantity)
            || ($kind === 'sell' ? $signed <= 0 : $signed >= 0))) {
            throw new InvalidArgumentException('Invalid trade evidence.');
        }
        if (! $trade && ($instrument !== '' || $quantity !== '')) {
            throw new InvalidArgumentException('Unexpected instrument fields.');
        }
        return new StatementMovement($this->date($date), null, $signed, 'EUR', $description,
            $page, $row, $this->money($balance), null, $trade ? 'investment_trade' : $kind,
            $trade ? $instrument : null, $trade ? $quantity : null);
    }
}
