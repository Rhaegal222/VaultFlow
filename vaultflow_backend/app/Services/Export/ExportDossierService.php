<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\Asset;
use App\Models\User;
use App\Repositories\AssetRepository;
use App\Services\Transactions\LegacyCashFlowPreview;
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
        protected LegacyCashFlowPreview $cashFlowPreview,
    ) {}

    /**
     * Build the payload for the "Net worth & transaction summary" export:
     * current assets and non-authoritative external candidate subtotals.
     * Complete cash flow and savings rate are unknown without coverage evidence.
     *
     * @return array{title:string, generated_at:string, user:array, sections:array}
     */
    public function buildNetWorthSummary(User $user, int $months = self::DEFAULT_MONTHS): array
    {
        $assets = $this->assetRepository->getAll($user)->sortByDesc('balance')->values();
        $totalAssets = (float) $assets->sum('balance');

        $today = Carbon::now();
        $preview = $this->cashFlowPreview->preview(
            $user, $today->copy()->subMonths($months)->toDateString(), $today->toDateString()
        );

        return [
            'title' => 'Riepilogo patrimonio e movimenti',
            'generated_at' => Carbon::now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'sections' => [
                $this->assetsSection($assets, $totalAssets),
                $this->transactionsByCategorySection($preview, $months),
                $this->cashFlowSection($preview),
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

    protected function transactionsByCategorySection(array $preview, int $months): array
    {
        $rows = array_map(fn (array $category) => [
            $this->humanize($category['category_id']),
            $category['count'],
            $this->formatMinor($category['income_minor']),
            $this->formatMinor($category['expense_minor']),
        ], $preview['external_candidate_categories']);

        return [
            'title' => sprintf('Candidati a flussi esterni per categoria (ultimi %d mesi)', $months),
            'narrative' => sprintf(
                'Sono inclusi %d movimenti candidati in EUR. Questi subtotali sono informativi e non certificano la natura esterna dei movimenti.',
                $preview['counts']['external_candidate']
            ),
            'table' => [
                'headers' => ['Categoria', 'N. movimenti', 'Entrate candidate', 'Uscite candidate'],
                'rows' => $rows,
            ],
        ];
    }

    protected function cashFlowSection(array $preview): array
    {
        $totals = $preview['external_candidate_totals'];
        $counts = $preview['counts'];

        return [
            'title' => 'Flussi candidati e completezza',
            'narrative' => 'Copertura sconosciuta: i flussi esterni completi e il tasso di risparmio non sono determinabili. I valori esclusi richiedono ulteriori evidenze; i subtotali non costituiscono contabilizzazione.',
            'table' => [
                'headers' => ['Voce', 'Valore'],
                'rows' => [
                    ['Entrate candidate EUR', $this->formatMinor($totals['income_minor'])],
                    ['Uscite candidate EUR', $this->formatMinor($totals['expense_minor'])],
                    ['Differenza dei candidati EUR', $this->formatMinor($totals['net_minor'])],
                    ['Trasferimenti non risolti', $counts['unresolved_transfer']],
                    ['Flag legacy non qualificati', $counts['legacy_transfer_flag']],
                    ['Importi o valute non qualificati', $counts['unqualified_money']],
                    ['Altri movimenti esclusi', $counts['other']],
                    ['Flussi esterni completi', 'n/d'],
                    ['Tasso di risparmio', 'n/d'],
                ],
            ],
        ];
    }

    private function formatMinor(int $minor): string
    {
        $absolute = abs($minor);
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string) intdiv($absolute, 100));
        return ($minor < 0 ? '-' : '').$whole.','.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT).' €';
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
