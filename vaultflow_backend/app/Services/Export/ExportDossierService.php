<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Contracts\Transaction\TransactionInterface;
use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\AssetRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Assembles "dossier" exports: professional-facing documents (net worth
 * summaries, anomaly reports, ...) built from the user's own app data and
 * rendered to PDF for handing to an accountant, consultant, etc.
 *
 * This is a foundation for several export types. Each export type gets its
 * own build*() method returning a generic payload of the shape:
 *
 *   [
 *       'title' => string,
 *       'generated_at' => ISO8601 string,
 *       'user' => ['name' => string, 'email' => string],
 *       'sections' => [
 *           [
 *               'title' => string,
 *               'narrative' => ?string,           // free-text paragraph
 *               'table' => ?['headers' => string[], 'rows' => array[]],
 *           ],
 *           ...
 *       ],
 *   ]
 *
 * so a single Blade view (resources/views/exports/dossier.blade.php) and a
 * single renderPdf() entry point can serve all of them.
 */
readonly class ExportDossierService
{
    /**
     * How many months of transaction history feed the summary by default.
     */
    protected const DEFAULT_MONTHS = 6;

    public function __construct(
        protected AssetRepository $assetRepository,
        protected TransactionInterface $transactionRepository,
    ) {}

    /**
     * Build the payload for the "Net worth & transaction summary" export:
     * current assets, recent transactions grouped by category, and an
     * approximate savings rate for the period.
     *
     * @return array{title:string, generated_at:string, user:array, sections:array}
     */
    public function buildNetWorthSummary(User $user, int $months = self::DEFAULT_MONTHS): array
    {
        $assets = $this->assetRepository->getAll($user)->sortByDesc('balance')->values();
        $totalAssets = (float) $assets->sum('balance');

        $since = Carbon::now()->subMonths($months)->startOfDay();
        $transactions = $this->transactionRepository->getSince($user, $since, ['INCOME', 'EXPENSE'])
            ->filter(fn (Transaction $transaction) => ! $transaction->is_internal_transfer)->values();

        $totalIncome = (float) $transactions->where('type', 'INCOME')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'EXPENSE')->sum('amount');
        $savingsRate = $totalIncome > 0
            ? round((($totalIncome - $totalExpense) / $totalIncome) * 100, 1)
            : null;

        return [
            'title' => 'Riepilogo patrimonio e movimenti',
            'generated_at' => Carbon::now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'sections' => [
                $this->assetsSection($assets, $totalAssets),
                $this->transactionsByCategorySection($transactions, $months),
                $this->savingsRateSection($totalIncome, $totalExpense, $savingsRate, $months),
            ],
        ];
    }

    /**
     * Render a dossier payload to a PDF document via the shared Blade view.
     */
    public function renderPdf(array $payload): PdfDocument
    {
        return Pdf::loadView('exports.dossier', ['dossier' => $payload])
            ->setPaper('a4');
    }

    /**
     * Convenience: build + render the net worth summary in one call.
     */
    public function netWorthSummaryPdf(User $user, int $months = self::DEFAULT_MONTHS): PdfDocument
    {
        return $this->renderPdf($this->buildNetWorthSummary($user, $months));
    }

    /**
     * @param  Collection<int, Asset>  $assets
     */
    protected function assetsSection(Collection $assets, float $totalAssets): array
    {
        $rows = $assets->map(fn (Asset $asset) => [
            $asset->name,
            $this->humanize($asset->type),
            $this->formatCurrency((float) $asset->balance),
        ])->all();

        $narrative = $assets->isEmpty()
            ? 'Nessun conto o attività tracciata al momento.'
            : sprintf(
                'Il patrimonio complessivo tracciato su %d conti/attività ammonta a %s.',
                $assets->count(),
                $this->formatCurrency($totalAssets)
            );

        return [
            'title' => 'Patrimonio attuale',
            'narrative' => $narrative,
            'table' => [
                'headers' => ['Conto / Attività', 'Tipo', 'Saldo'],
                'rows' => $rows,
            ],
        ];
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    protected function transactionsByCategorySection(Collection $transactions, int $months): array
    {
        $grouped = $transactions->groupBy(fn (Transaction $t) => $t->category_id ?? 'altro');

        $summaries = $grouped->map(function (Collection $items, string $categoryId) {
            $income = (float) $items->where('type', 'INCOME')->sum('amount');
            $expense = (float) $items->where('type', 'EXPENSE')->sum('amount');

            return [
                'category' => $this->humanize($categoryId),
                'count' => $items->count(),
                'income' => $income,
                'expense' => $expense,
            ];
        })->sortByDesc('expense')->values();

        $rows = $summaries->map(fn (array $row) => [
            $row['category'],
            $row['count'],
            $this->formatCurrency($row['income']),
            $this->formatCurrency($row['expense']),
        ])->all();

        $narrative = $transactions->isEmpty()
            ? sprintf('Nessuna transazione registrata negli ultimi %d mesi.', $months)
            : sprintf(
                'Negli ultimi %d mesi sono state registrate %d transazioni su %d categorie.',
                $months,
                $transactions->count(),
                $summaries->count()
            );

        return [
            'title' => sprintf('Transazioni recenti per categoria (ultimi %d mesi)', $months),
            'narrative' => $narrative,
            'table' => [
                'headers' => ['Categoria', 'N. movimenti', 'Entrate', 'Uscite'],
                'rows' => $rows,
            ],
        ];
    }

    protected function savingsRateSection(
        float $totalIncome,
        float $totalExpense,
        ?float $savingsRate,
        int $months
    ): array {
        $net = $totalIncome - $totalExpense;

        if ($savingsRate === null) {
            $narrative = 'Non è stato possibile calcolare il tasso di risparmio: nessuna entrata registrata nel periodo considerato.';
        } else {
            $narrative = sprintf(
                'Nel periodo considerato (%d mesi) il tasso di risparmio è pari al %s%%, con entrate per %s e uscite per %s (differenza: %s).',
                $months,
                number_format($savingsRate, 1, ',', '.'),
                $this->formatCurrency($totalIncome),
                $this->formatCurrency($totalExpense),
                $this->formatCurrency($net)
            );
        }

        return [
            'title' => 'Tasso di risparmio',
            'narrative' => $narrative,
            'table' => [
                'headers' => ['Voce', 'Importo'],
                'rows' => [
                    ['Entrate totali', $this->formatCurrency($totalIncome)],
                    ['Uscite totali', $this->formatCurrency($totalExpense)],
                    ['Risparmio netto', $this->formatCurrency($net)],
                    ['Tasso di risparmio', $savingsRate === null ? 'n/d' : number_format($savingsRate, 1, ',', '.').'%'],
                ],
            ],
        ];
    }

    protected function humanize(?string $value): string
    {
        if (! $value) {
            return 'Non specificato';
        }

        return Str::of($value)
            ->replace(['_', '-'], ' ')
            ->lower()
            ->ucfirst()
            ->toString();
    }

    protected function formatCurrency(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' €';
    }
}
