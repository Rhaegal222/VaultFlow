<?php
declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

use App\Services\Documents\BoundedDocumentProcess;
use App\Services\Documents\LocalPdfOcrFallback;
use App\Services\Documents\TesseractOcrProvider;
use App\Services\Documents\PopplerPdfExtractor;
use App\Data\Documents\PdfExtraction;

$process = new BoundedDocumentProcess();
$check = static function (bool $ok, string $label): void {
    if (! $ok) { throw new RuntimeException('Failed smoke check: '.$label); }
    echo "PASS: ".$label.PHP_EOL;
};
$secret = tempnam('/tmp', 'vf-smoke-');
if ($secret === false) { throw new RuntimeException('Cannot create synthetic fixture'); }
try {
    file_put_contents($secret, 'synthetic-only');
    putenv('VF_SYNTHETIC_ISOLATION_SECRET=synthetic-only');
    $result = $process->run([PHP_BINARY, '-n', '-r',
        'echo json_encode([getenv("VF_SYNTHETIC_ISOLATION_SECRET"), @file_get_contents($argv[1]), @file_put_contents($argv[1],"modified"), @file_get_contents("/proc/self/limits"), @stream_socket_client("tcp://127.0.0.1:5432",$errno,$errstr,1)!==false]);',
        $secret], '', 5, 2048);
    $check(json_decode($result, true, 512, JSON_THROW_ON_ERROR) === [false,false,false,false,false], 'native process isolation');
    $check(file_get_contents($secret) === 'synthetic-only', 'original file unchanged');
    // Build a minimal PDF without development-only dependencies.
    $stream = "BT /F1 30 Tf 50 700 Td (SYNTHETIC DOCUMENT) Tj ET";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        "<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream",
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i+1)." 0 obj\n".$object."\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    foreach (array_slice($offsets, 1) as $offset) { $pdf .= sprintf("%010d 00000 n \n", $offset); }
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    $native = (new PopplerPdfExtractor($process))->extract($pdf);
    $check(str_contains($native->text(), 'SYNTHETIC DOCUMENT'), 'native PDF extraction');
    $ocr = (new LocalPdfOcrFallback($process, new TesseractOcrProvider($process)))->fill($pdf, new PdfExtraction(['']));
    $check(str_contains($ocr['extraction']->text(), 'SYNTHETIC'), 'local OCR');
} finally {
    unlink($secret);
    putenv('VF_SYNTHETIC_ISOLATION_SECRET');
}
