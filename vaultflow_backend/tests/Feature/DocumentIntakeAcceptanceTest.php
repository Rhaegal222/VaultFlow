<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DocumentIntakeAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
    }

    public function test_content_mime_not_filename_controls_intake(): void
    {
        $this->authenticate();
        $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('misleading.pdf', 'Synthetic text evidence')])
            ->assertOk()->assertJsonPath('data.mime_type', 'text/plain');
    }

    public function test_csv_intake_preserves_original_bytes(): void
    {
        $this->authenticate();
        $csv = "date,description,amount\n2035-01-02,Synthetic,1.23\n2035-01-03,Example,2.34\n";
        $id = $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('example.csv', $csv)])
            ->assertOk()->json('data.id');
        $doc = \App\Models\FinancialDocument::findOrFail($id);
        $this->assertContains($doc->mime_type, ['text/plain', 'text/csv']);
        $this->assertSame($csv, base64_decode($doc->encrypted_content, true));
    }

    public function test_png_intake_uses_actual_image_header(): void
    {
        $this->authenticate();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true);
        $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('example.png', $png)])
            ->assertOk()->assertJsonPath('data.mime_type', 'image/png');
    }

    public function test_jpeg_intake_preserves_original_bytes(): void
    {
        $this->authenticate();
        $jpeg = hex2bin('ffd8ffe000104a46494600010100000100010000ffc0000b080001000101011100ffd9');
        $id = $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('example.jpg', $jpeg)])
            ->assertOk()->assertJsonPath('data.mime_type', 'image/jpeg')->json('data.id');
        $this->assertSame($jpeg, base64_decode(\App\Models\FinancialDocument::findOrFail($id)->encrypted_content, true));
    }

    public static function invalidFiles(): array
    {
        return [
            'empty' => [''],
            'blank' => [" \n\t  "],
            'invalid UTF-8' => ["Synthetic text \xff"],
            'oversized text' => [str_repeat('Synthetic text ', 80000)],
            'unsupported binary' => ["PK\x03\x04".str_repeat("\0", 128)],
        ];
    }

    #[DataProvider('invalidFiles')]
    public function test_invalid_content_is_not_persisted(string $bytes): void
    {
        $this->authenticate();
        $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('example.txt', $bytes)])
            ->assertUnprocessable();
        $this->assertDatabaseCount('financial_documents', 0);
    }

    public function test_upload_size_limit_is_enforced(): void
    {
        $this->authenticate();
        $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('oversize.txt', str_repeat('x', 5 * 1024 * 1024 + 1))])
            ->assertUnprocessable();
        $this->assertDatabaseCount('financial_documents', 0);
    }
}
