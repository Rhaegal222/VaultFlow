<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\PdfExtractor;
use App\Data\Documents\PdfExtraction;
use RuntimeException;
use Smalot\PdfParser\Parser;

final class SmalotPdfExtractor implements PdfExtractor
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_PAGES = 100;
    private const MAX_TEXT_BYTES = 1024 * 1024;

    public function extract(string $bytes): PdfExtraction
    {
        if (strlen($bytes) > self::MAX_BYTES || ! str_starts_with($bytes, '%PDF-')) {
            throw new RuntimeException('Invalid PDF input.');
        }

        try {
            $document = (new Parser())->parseContent($bytes);
            $pages = $document->getPages();
            if (count($pages) < 1 || count($pages) > self::MAX_PAGES) {
                throw new RuntimeException('Invalid page count.');
            }
            $result = [];
            $total = 0;
            foreach ($pages as $page) {
                $text = trim($page->getText());
                $total += strlen($text);
                if ($total > self::MAX_TEXT_BYTES) {
                    throw new RuntimeException('Text limit exceeded.');
                }
                $result[] = $text;
            }

            return new PdfExtraction($result);
        } catch (\Throwable) {
            // Do not expose parser errors: they can contain document content.
            throw new RuntimeException('PDF extraction failed.');
        }
    }
}
