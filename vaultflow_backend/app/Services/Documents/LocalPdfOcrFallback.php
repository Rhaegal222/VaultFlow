<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\OcrProvider;
use App\Data\Documents\PdfExtraction;
use RuntimeException;

final class LocalPdfOcrFallback
{
    public function __construct(private BoundedDocumentProcess $process, private OcrProvider $ocr) {}

    /**
     * OCR only missing pages. Return evidence separately, never promote OCR
     * output to verified data. Fail closed if any requested page cannot be read.
     * @return array{extraction:PdfExtraction,ocrPages:array}
     */
    public function fill(string $pdf, PdfExtraction $native): array
    {
        if (! $this->ocr->isLocal() || ! str_starts_with($pdf, '%PDF-') || strlen($pdf) > 5 * 1024 * 1024
            || count($native->pages) > 100 || count($native->pagesWithoutText()) > 10) {
            throw new RuntimeException('OCR request not permitted or exceeds limits.');
        }
        $pages = $native->pages;
        $evidence = [];
        $totalWords = 0;
        foreach ($native->pagesWithoutText() as $page) {
            $image = $this->process->run(['pdftoppm', '-f', (string) $page, '-l', (string) $page,
                '-scale-to', '2400', '-singlefile', '-png', '-'], $pdf, 20, 16 * 1024 * 1024);
            $result = $this->ocr->recognize($image);
            if (trim($result->text) === '') {
                throw new RuntimeException('OCR page requires manual review.');
            }
            $totalWords += count($result->words);
            if ($totalWords > 30000) {
                throw new RuntimeException('OCR document word limit.');
            }
            $pages[$page - 1] = $result->text;
            $evidence[$page] = $result;
            if (strlen(implode("\n", $pages)) > 1024 * 1024) {
                throw new RuntimeException('OCR text limit.');
            }
        }
        return ['extraction' => new PdfExtraction($pages, $native->positionedPages), 'ocrPages' => $evidence];
    }
}
