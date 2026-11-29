<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StatementMovement;
use App\Enums\FinancialDocumentType;
use InvalidArgumentException;

final class BancoPostaStatementParser extends DelimitedStatementParser
{
    public function id(): string { return 'bancoposta_delimited'; }
    public function type(): FinancialDocumentType { return FinancialDocumentType::BankStatement; }
    protected function institution(): string { return 'BancoPosta'; }
    protected function separator(): string { return ','; }

    protected function movement(array $columns, int $page, int $row): StatementMovement
    {
        if (count($columns) !== 5) {
            throw new InvalidArgumentException('Unsupported BancoPosta row.');
        }
        [$booking, $value, $description, $debit, $credit] = $columns;
        if (($debit === '') === ($credit === '')) {
            throw new InvalidArgumentException('Ambiguous debit and credit columns.');
        }
        $amount = $this->money($debit !== '' ? $debit : $credit);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Invalid movement amount.');
        }
        return new StatementMovement($this->date($booking), $this->date($value),
            $debit !== '' ? -$amount : $amount, 'EUR', $description, $page, $row);
    }
}
