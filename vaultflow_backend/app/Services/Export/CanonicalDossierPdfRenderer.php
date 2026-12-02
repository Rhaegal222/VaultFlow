<?php

declare(strict_types=1);

namespace App\Services\Export;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Isolated technical PDF candidate. No route, authorization, persistence or
 * legacy fallback. Caller must independently authorize the frozen input.
 */
final class CanonicalDossierPdfRenderer
{
    private const MAX_PDF_BYTES = 1048576;

    private const LINE_BYTES = 88;

    public function render(CanonicalDossierRenderInput $input): string
    {
        $data = CanonicalDossierExactText::project($input);
        $scope = $data['scope'];
        $window = $data['sample_window'];
        $lines = [
            'Canonical dossier - technical preview',
            'Observed at: '.$data['observed_at'],
            'Selected month: '.$data['selected_month'],
            'Qualified: '.($data['qualified'] ? 'yes' : 'no'),
            'Scope: '.$scope['account_count'].' account(s); owner-wide: no',
            'Denomination: '.$scope['currency'].'; scale: '.$scope['scale'],
            'Sample: '.$window['first_month'].' to '.$window['last_month'],
            'Sample count: '.$window['count'].'; limit: '.$window['max_complete_months'],
            'Posting authority: no',
            '',
        ];
        foreach ($data['metrics'] as $name => $metric) {
            $lines[] = $name.' ['.$metric['state'].']';
            if ($metric['exact_text'] !== null) {
                // Explicit continuation lines preserve even maximum-length
                // rational tokens without relying on HTML word wrapping.
                foreach (str_split($metric['exact_text'], self::LINE_BYTES) as $chunk) {
                    $lines[] = '  '.$chunk;
                }
            }
        }
        $text = implode("\n", $lines);
        if (strlen($text) > 8192 || count($lines) > 56) {
            throw new RuntimeException('Canonical dossier PDF text exceeds supported bounds.');
        }

        // No arbitrary HTML, URLs, images, styles or user-provided templates.
        // Fixed ASCII tokens are escaped even though the input is allowlisted.
        $html = '<!doctype html><html><head><meta charset="UTF-8"><title>Canonical dossier - technical preview</title><style>'
            .'@page { margin: 36pt; } body { margin: 0; }'
            .'pre { margin: 0; font-family: Courier; font-size: 8pt; line-height: 12pt; white-space: pre; }'
            .'</style></head><body><pre>'
            .htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            .'</pre></body></html>';

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('Courier');
        $pdf = new Dompdf($options);
        $pdf->setPaper('a4', 'portrait');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();
        if ($pdf->getCanvas()->get_page_count() !== 1) {
            throw new RuntimeException('Canonical dossier PDF exceeds supported page count.');
        }
        $bytes = $pdf->output();
        if (! str_starts_with($bytes, '%PDF-') || strlen($bytes) > self::MAX_PDF_BYTES) {
            throw new RuntimeException('Canonical dossier PDF exceeds supported output bounds.');
        }

        return $bytes;
    }
}
