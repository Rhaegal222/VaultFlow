<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\StatementParser;
use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\NormalizedStatement;
use App\Data\Documents\PdfExtraction;
use App\Data\Documents\StatementMovement;
use DateTimeImmutable;
use InvalidArgumentException;

abstract class DelimitedStatementParser implements StatementParser
{
    abstract protected function institution(): string;
    abstract protected function separator(): string;
    abstract protected function movement(array $columns, int $page, int $row): StatementMovement;

    public function version(): string { return '0.1.0'; }

    public function supports(PdfExtraction $document): bool
    {
        return $document->pagesWithoutText() === []
            && str_contains(mb_strtolower($document->text()), mb_strtolower($this->institution()))
            && preg_match('/estratto conto|statement/iu', $document->text()) === 1;
    }

    protected function date(string $raw): string
    {
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $raw);
            if ($date !== false && $date->format($format) === $raw) {
                return $date->format('Y-m-d');
            }
        }
        throw new InvalidArgumentException('Invalid statement date.');
    }

    protected function money(string $raw): int
    {
        return ExactMoney::parse($raw, $this->separator());
    }

    public function parseStatement(PdfExtraction $document): NormalizedStatement
    {
        if (! $this->supports($document)) {
            throw new InvalidArgumentException('Unsupported statement.');
        }
        $metadata = [];
        $movements = [];
        foreach ($document->pages as $page => $text) {
            foreach (preg_split('/\R/u', $text) ?: [] as $row => $line) {
                $line = trim($line);
                if ($line === '' || preg_match('/^(BancoPosta|Trade Republic|Estratto conto|Statement|Pagina \d+|Page \d+)$/iu', $line)) {
                    continue;
                }
                if (preg_match('/^(Periodo|Period|Valuta|Currency|Saldo iniziale|Opening balance|Saldo finale|Closing balance|Totale entrate|Total credits|Totale uscite|Total debits)\s*:\s*(.+)$/iu', $line, $m)) {
                    $key = match (mb_strtolower($m[1])) {
                        'periodo', 'period' => 'period',
                        'valuta', 'currency' => 'currency',
                        'saldo iniziale', 'opening balance' => 'opening',
                        'saldo finale', 'closing balance' => 'closing',
                        'totale entrate', 'total credits' => 'credits',
                        'totale uscite', 'total debits' => 'debits',
                    };
                    if (isset($metadata[$key]) && $metadata[$key] !== $m[2]) {
                        throw new InvalidArgumentException('Conflicting statement metadata.');
                    }
                    $metadata[$key] = $m[2];
                    continue;
                }
                $columns = array_map('trim', explode('|', $line));
                if (count($columns) < 2 || count($movements) >= 10000) {
                    throw new InvalidArgumentException('Unsupported statement row layout or limit.');
                }
                $sources = $document->sourceRows[$page + 1][$row + 1] ?? [];
                $sourceRow = $sources[0]['row'] ?? ($row + 1);
                $movement = $this->movement($columns, $page + 1, $sourceRow);
                $movements[] = $sources === [] ? $movement : new StatementMovement(
                    ...array_replace(get_object_vars($movement), ['sourceRows' => $sources])
                );
            }
        }
        foreach (['period', 'currency', 'opening', 'closing', 'credits', 'debits'] as $required) {
            if (! isset($metadata[$required])) {
                throw new InvalidArgumentException('Missing required statement evidence.');
            }
        }
        $period = preg_split('/\s+(?:-|–|to|al)\s+/u', $metadata['period']);
        if (count($period) !== 2 || $metadata['currency'] !== 'EUR') {
            throw new InvalidArgumentException('Unsupported statement period or currency.');
        }
        return new NormalizedStatement('EUR', $this->date($period[0]), $this->date($period[1]),
            $this->money($metadata['opening']), $this->money($metadata['closing']),
            $this->money($metadata['credits']), $this->money($metadata['debits']), $movements);
    }

    public function parse(PdfExtraction $document): DocumentParseResult
    {
        $statement = $this->parseStatement($document);
        $validation = (new StatementValidator())->validate($statement);
        return new DocumentParseResult($this->type(), $this->id(), $this->version(),
            ['statement' => $statement, 'validation' => $validation],
            array_merge(['manual_review_required'], $validation->errors, $validation->missingEvidence),
            array_values(array_unique(array_merge(...array_map(static fn (StatementMovement $m) =>
                $m->sourceRows === [] ? [$m->page] : array_column($m->sourceRows, 'page'), $statement->movements)))));
    }
}
