<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StatementMovement;
use App\Enums\FinancialDocumentType;
use InvalidArgumentException;

final class TradeRepublicStatementParser extends DelimitedStatementParser
{
    public function version(): string { return '0.4.0'; }

    public function parseStatement(\App\Data\Documents\PdfExtraction $document): \App\Data\Documents\NormalizedStatement
    {
        if (preg_match('/^\s*(?:\d{2}\/\d{2}\/\d{4}|\d{4}-\d{2}-\d{2})\s*\|/m', $document->text())) {
            return parent::parseStatement($document);
        }
        return parent::parseStatement((new TradeRepublicPositionedLayout())->normalize($document));
    }

    public function parse(\App\Data\Documents\PdfExtraction $document): \App\Data\Documents\DocumentParseResult
    {
        $split = (new TradeRepublicCustodyLayout())->split($document);
        $result = parent::parse($split['cash']);
        if ($split['custody'] === null) {
            return $result;
        }
        return new \App\Data\Documents\DocumentParseResult($result->type, $result->parserId, $result->parserVersion,
            array_replace($result->fields, ['custody' => $split['custody']]),
            array_merge($result->warnings, ['custody_requires_separate_review']),
            array_values(array_unique(array_merge($result->evidencePages, array_column($split['custody']['positions'], 'page')))));
    }

    public function id(): string { return 'trade_republic_delimited'; }
    public function type(): FinancialDocumentType { return FinancialDocumentType::BrokerStatement; }
    protected function institution(): string { return 'Trade Republic'; }
    protected function separator(): string { return '.'; }

    protected function movement(array $columns, int $page, int $row): StatementMovement
    {
        // V1: booking|kind|description|amount|balance|instrument|quantity.
        // V2: booking|value|kind|description|amount|balance|instrument|quantity.
        $valueDate = null;
        if (count($columns) === 8) {
            $rawValueDate = array_splice($columns, 1, 1)[0];
            $valueDate = $rawValueDate === '' ? null : $this->date($rawValueDate);
        }
        if (count($columns) !== 7) {
            throw new InvalidArgumentException('Unsupported broker row.');
        }
        [$date, $kind, $description, $amount, $balance, $instrument, $quantity] = $columns;
        $allowed = ['transfer', 'card_payment', 'interest', 'dividend', 'buy', 'sell', 'savings_plan', 'tax', 'refund', 'money_market_buy', 'money_market_sell'];
        if (! in_array($kind, $allowed, true)) {
            throw new InvalidArgumentException('Unknown broker movement kind.');
        }
        $signed = $this->money($amount);
        $trade = in_array($kind, ['buy', 'sell', 'savings_plan', 'money_market_buy', 'money_market_sell'], true);
        if ($trade && (! preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $instrument)
            || ! preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,12})?$/D', $quantity)
            || ! preg_match('/[1-9]/', $quantity)
            || (in_array($kind, ['sell', 'money_market_sell'], true) ? $signed <= 0 : $signed >= 0))) {
            throw new InvalidArgumentException('Invalid trade evidence.');
        }
        if (! $trade && ($instrument !== '' || $quantity !== '')) {
            throw new InvalidArgumentException('Unexpected instrument fields.');
        }
        return new StatementMovement($this->date($date), $valueDate, $signed, 'EUR', $description,
            $page, $row, $this->money($balance), null, $trade ? 'investment_trade' : $kind,
            $trade ? $instrument : null, $trade ? $quantity : null, $trade ? $kind : null);
    }
}
