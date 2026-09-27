<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;

/**
 * Turns an uploaded payslip PDF into plain text, so PayslipExtractionService
 * (which only ever deals with text) doesn't need to know PDFs exist. Kept as
 * its own class rather than folded into the controller since "PDF -> text"
 * is a distinct, swappable concern (e.g. OCR fallback for scanned payslips
 * could be added here later without touching the AI extraction step).
 */
class PdfTextExtractionService
{
    public function extractText(UploadedFile $file): string
    {
        try {
            $parser = new Parser();
            $document = $parser->parseFile($file->getRealPath());
            $text = trim($document->getText());
        } catch (\Throwable $e) {
            Log::error('PdfTextExtraction: failed to parse PDF', ['error' => $e->getMessage()]);
            throw new \RuntimeException('Impossibile leggere il PDF caricato: il file potrebbe essere corrotto, protetto o una scansione senza testo selezionabile.');
        }

        if ($text === '') {
            throw new \RuntimeException('Nessun testo estraibile dal PDF caricato: potrebbe essere una scansione senza OCR.');
        }

        return $text;
    }
}
