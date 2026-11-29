<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Documents\DocumentParser;
use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use App\Services\Documents\DocumentParserRegistry;
use Tests\TestCase;

final class DocumentParserRegistryIntegrationTest extends TestCase
{
    public function test_container_registry_contains_all_builtin_types(): void
    {
        $catalog = app(DocumentParserRegistry::class)->catalog();
        $this->assertCount(8, $catalog);
        $expected = array_map(static fn ($type) => $type->value,
            array_filter(FinancialDocumentType::cases(), static fn ($type) => $type !== FinancialDocumentType::Unknown));
        $this->assertEqualsCanonicalizing($expected, array_column($catalog, 'type'));
    }

    public function test_tagged_extension_is_discovered_without_processing_service_changes(): void
    {
        $parser = new class implements DocumentParser {
            public function id(): string { return 'synthetic_extension'; }
            public function version(): string { return '1.0.0'; }
            public function type(): FinancialDocumentType { return FinancialDocumentType::MedicalCertificate; }
            public function supports(PdfExtraction $document): bool { return $document->text() === 'Synthetic extension'; }
            public function parse(PdfExtraction $document): DocumentParseResult
            {
                return new DocumentParseResult($this->type(), $this->id(), $this->version(), [], ['manual_review_required'], []);
            }
        };
        $this->app->instance('documents.parser.synthetic_extension', $parser);
        $this->app->tag(['documents.parser.synthetic_extension'], 'documents.parsers');
        $registry = app(DocumentParserRegistry::class);
        $this->assertSame($parser, $registry->select(FinancialDocumentType::MedicalCertificate, new PdfExtraction(['Synthetic extension'])));
        $this->assertNull($registry->select(FinancialDocumentType::Unknown, new PdfExtraction(['Synthetic extension'])));
        $competing = new class implements DocumentParser {
            public function id(): string { return 'competing_extension'; }
            public function version(): string { return '1.0.0'; }
            public function type(): FinancialDocumentType { return FinancialDocumentType::MedicalCertificate; }
            public function supports(PdfExtraction $document): bool { return true; }
            public function parse(PdfExtraction $document): DocumentParseResult
            {
                return new DocumentParseResult($this->type(), $this->id(), $this->version(), [], [], []);
            }
        };
        $registry->register($competing);
        $this->assertNull($registry->select(FinancialDocumentType::MedicalCertificate, new PdfExtraction(['Synthetic extension'])));
    }
}
