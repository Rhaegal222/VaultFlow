<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Services\Documents\BoundedDocumentProcess;
use App\Services\Documents\LocalPdfOcrFallback;
use App\Services\Documents\TesseractOcrProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class LocalOcrTest extends TestCase
{
    public function test_local_ocr_reads_synthetic_page_with_coordinates(): void
    {
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<html><body><p style="font-size:36pt">SYNTHETIC DOCUMENT</p><p style="font-size:28pt">TEST PAGE</p></body></html>');
        $pdf->render();
        $process = new BoundedDocumentProcess();
        $provider = new TesseractOcrProvider($process);
        $fallback = new LocalPdfOcrFallback($process, $provider);
        $result = $fallback->fill($pdf->output(), new PdfExtraction(['']));
        $this->assertStringContainsString('SYNTHETIC', $result['extraction']->text());
        $this->assertNotEmpty($result['ocrPages'][1]->words);
        $this->assertGreaterThan(0, $result['ocrPages'][1]->words[0]['width']);
        $this->assertTrue($provider->isLocal());
    }

    public function test_invalid_image_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        (new TesseractOcrProvider(new BoundedDocumentProcess()))->recognize('invalid');
    }

    public function test_native_text_is_not_replaced(): void
    {
        $process = new BoundedDocumentProcess();
        $fallback = new LocalPdfOcrFallback($process, new TesseractOcrProvider($process));
        $result = $fallback->fill('%PDF-synthetic', new PdfExtraction(['Existing text']));
        $this->assertSame(['Existing text'], $result['extraction']->pages);
        $this->assertSame([], $result['ocrPages']);
    }

    public function test_process_output_limit_is_enforced(): void
    {
        $this->expectException(RuntimeException::class);
        (new BoundedDocumentProcess())->run([PHP_BINARY, '-n', '-r', 'echo str_repeat("x", 10000);'], '', 5, 100);
    }
    public function test_native_process_does_not_inherit_application_secrets(): void
    {
        $key = 'VF_SYNTHETIC_ISOLATION_SECRET';
        $previous = getenv($key);
        putenv($key.'=synthetic-secret');
        try {
            $result = (new BoundedDocumentProcess())->run([PHP_BINARY, '-n', '-r',
                'echo json_encode([getenv("VF_SYNTHETIC_ISOLATION_SECRET"), getenv("DB_PASSWORD"), getenv("APP_KEY"), getcwd()]);'],
                '', 5, 1024);
            $this->assertSame([false, false, false, '/tmp'], json_decode($result, true, 512, JSON_THROW_ON_ERROR));
        } finally {
            putenv($previous === false ? $key : $key.'='.$previous);
        }
    }
    public function test_native_sandbox_denies_private_files_and_network(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vf-synthetic-secret-');
        file_put_contents($path, 'synthetic secret');
        try {
            $result = (new BoundedDocumentProcess())->run([PHP_BINARY, '-n', '-r',
                'echo json_encode([@file_get_contents($argv[1]), @stream_socket_client("tcp://127.0.0.1:5432", $errno, $errstr, 1) !== false, @file_put_contents($argv[1], "changed")]);',
                $path], '', 5, 1024);
            $this->assertSame([false, false, false], json_decode($result, true, 512, JSON_THROW_ON_ERROR));
            $this->assertSame('synthetic secret', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }
}
