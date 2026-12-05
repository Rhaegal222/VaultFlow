<?php

declare(strict_types=1);

namespace App\Data\Documents;

final readonly class PdfExtraction
{
    /** @param list<string> $pages */
    public function __construct(public array $pages, public array $positionedPages = [], public array $sourceRows = [])
    {
    }

    public function text(): string
    {
        return trim(implode("\n\f\n", $this->pages));
    }

    /** @return list<int> One-based page numbers requiring OCR. */
    public function pagesWithoutText(): array
    {
        $missing = [];
        foreach ($this->pages as $index => $page) {
            if (trim($page) === '') {
                $missing[] = $index + 1;
            }
        }

        return $missing;
    }
}
