<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\OcrProvider;
use App\Data\Documents\OcrPage;
use RuntimeException;

final class TesseractOcrProvider implements OcrProvider
{
    public function __construct(private BoundedDocumentProcess $process) {}

    public function id(): string { return 'tesseract_local'; }

    public function isLocal(): bool { return true; }

    public function recognize(string $imageBytes): OcrPage
    {
        if (strlen($imageBytes) > 16 * 1024 * 1024) {
            throw new RuntimeException('Image size limit.');
        }
        $info = @getimagesizefromstring($imageBytes);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)
            || $info[0] < 1 || $info[1] < 1 || $info[0] > 6000 || $info[1] > 6000
            || $info[0] * $info[1] > 16000000) {
            throw new RuntimeException('Unsupported image or pixel limit.');
        }
        $tsv = $this->process->run(['tesseract', 'stdin', 'stdout', '-l', 'ita+eng', '--psm', '3', 'tsv'],
            $imageBytes, 25, 2 * 1024 * 1024);
        $words = [];
        $lines = [];
        foreach (explode("\n", $tsv) as $line) {
            $columns = explode("\t", rtrim($line, "\r"), 12);
            if (count($columns) !== 12 || $columns[0] !== '5' || trim($columns[11]) === '') {
                continue;
            }
            if (! is_numeric($columns[10]) || (float) $columns[10] < 0 || (float) $columns[10] > 100) {
                continue;
            }
            $geometry = array_slice($columns, 6, 4);
            foreach ($geometry as $coordinate) {
                if (! preg_match('/^[0-9]{1,6}$/D', $coordinate)) {
                    throw new RuntimeException('Invalid OCR geometry.');
                }
            }
            [$left, $top, $width, $height] = array_map('intval', $geometry);
            if ($width < 1 || $height < 1 || $left + $width > $info[0] || $top + $height > $info[1]
                || count($words) >= 20000) {
                throw new RuntimeException('OCR geometry or word limit.');
            }
            $word = trim($columns[11]);
            $key = implode(':', array_slice($columns, 1, 4));
            $lines[$key][] = $word;
            $words[] = ['text' => $word, 'left' => (int) $columns[6], 'top' => (int) $columns[7],
                'width' => (int) $columns[8], 'height' => (int) $columns[9], 'confidence' => (float) $columns[10]];
        }
        return new OcrPage(implode("\n", array_map(static fn (array $line): string => implode(' ', $line), $lines)), $words, $info[0], $info[1]);
    }
}
