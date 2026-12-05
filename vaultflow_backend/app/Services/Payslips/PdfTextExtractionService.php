<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use App\Services\Documents\PopplerPdfExtractor;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/** Legacy plain-text facade over the shared page-aware PDF extractor. */
class PdfTextExtractionService
{
    public function extractText(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        if (! $file->isValid() || $path === false || $file->getSize() > 5 * 1024 * 1024) {
            throw new RuntimeException('Documento PDF non valido.');
        }
        $bytes = @file_get_contents($path, false, null, 0, 5 * 1024 * 1024 + 1);
        if ($bytes === false) {
            throw new RuntimeException('Documento PDF non leggibile.');
        }

        $result = (new PopplerPdfExtractor(new \App\Services\Documents\BoundedDocumentProcess()))->extract($bytes);
        if ($result->text() === '' || $result->pagesWithoutText() !== []) {
            throw new RuntimeException('Documento PDF con pagine prive di testo: necessaria revisione OCR.');
        }

        return $result->text();
    }
}
