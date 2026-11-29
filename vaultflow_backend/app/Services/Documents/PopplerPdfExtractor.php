<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\PdfExtractor;
use App\Data\Documents\PdfExtraction;
use RuntimeException;

final class PopplerPdfExtractor implements PdfExtractor
{
    public function __construct(private BoundedDocumentProcess $process) {}

    public function extract(string $bytes): PdfExtraction
    {
        if (strlen($bytes) > 5 * 1024 * 1024 || ! str_starts_with($bytes, '%PDF-')) {
            throw new RuntimeException('Invalid PDF input.');
        }
        try {
            $info = $this->process->run(['pdfinfo', '-'], $bytes, 10, 65536);
            if (! preg_match('/^Pages:\s+([0-9]+)\s*$/m', $info, $match)
                || (int) $match[1] < 1 || (int) $match[1] > 100
                || ! preg_match('/^Encrypted:\s+no\b/m', $info)) {
                throw new RuntimeException('Unsupported PDF metadata.');
            }
            $count = (int) $match[1];
            $xml = $this->process->run(['pdftotext', '-enc', 'UTF-8', '-bbox-layout', '-', '-'], $bytes, 20, 12 * 1024 * 1024);
            $dom = new \DOMDocument();
            // Do not load DTDs or resolve entities; no external resource access.
            if (! $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                throw new RuntimeException('Invalid layout output.');
            }
            $xpath = new \DOMXPath($dom);
            $nodes = $xpath->query('//*[local-name()="page"]');
            if ($nodes === false || $nodes->length !== $count) {
                throw new RuntimeException('Unexpected page count.');
            }
            $pages = [];
            $positioned = [];
            $total = 0;
            $words = 0;
            foreach ($nodes as $index => $page) {
                $width = $this->number($page, 'width');
                $height = $this->number($page, 'height');
                if ($width <= 0 || $height <= 0 || $width > 20000 || $height > 20000) {
                    throw new RuntimeException('Invalid page geometry.');
                }
                $lines = [];
                $tokens = [];
                foreach ($xpath->query('.//*[local-name()="line"]', $page) as $line) {
                    $lineWords = [];
                    foreach ($xpath->query('./*[local-name()="word"]', $line) as $word) {
                        $text = $word->textContent;
                        $total += strlen($text) + 1;
                        if (++$words > 100000 || $total > 1024 * 1024) {
                            throw new RuntimeException('PDF text limit.');
                        }
                        $box = ['x_min' => $this->number($word, 'xMin'), 'y_min' => $this->number($word, 'yMin'),
                            'x_max' => $this->number($word, 'xMax'), 'y_max' => $this->number($word, 'yMax')];
                        if ($box['x_max'] < $box['x_min'] || $box['y_max'] < $box['y_min']) {
                            throw new RuntimeException('Invalid word geometry.');
                        }
                        $tokens[] = ['text' => $text, ...$box];
                        $lineWords[] = $text;
                    }
                    $lines[] = implode(' ', $lineWords);
                }
                $pages[] = implode("\n", $lines);
                $positioned[$index + 1] = ['width' => $width, 'height' => $height, 'words' => $tokens];
            }
            return new PdfExtraction($pages, $positioned);
        } catch (\Throwable) {
            throw new RuntimeException('PDF extraction failed or exceeded limits.');
        }
    }

    private function number(\DOMElement $element, string $attribute): float
    {
        $raw = $element->getAttribute($attribute);
        if (! is_numeric($raw) || ! is_finite((float) $raw) || abs((float) $raw) > 100000) {
            throw new RuntimeException('Invalid PDF geometry.');
        }
        return (float) $raw;
    }
}
