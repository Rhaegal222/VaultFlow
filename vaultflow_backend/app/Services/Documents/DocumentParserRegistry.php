<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\Documents\DocumentParser;
use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use InvalidArgumentException;

final class DocumentParserRegistry
{
    /** @var array<string, DocumentParser> */
    private array $parsers = [];

    public function register(DocumentParser $parser): void
    {
        $key = $parser->id().':'.$parser->version();
        if (isset($this->parsers[$key])) {
            throw new InvalidArgumentException('Duplicate parser registration.');
        }
        $this->parsers[$key] = $parser;
    }

    public function select(FinancialDocumentType $type, PdfExtraction $document): ?DocumentParser
    {
        // Never pick arbitrarily between competing formats or parser versions.
        if ($type === FinancialDocumentType::Unknown || $document->pagesWithoutText() !== []) {
            return null;
        }
        $matches = array_values(array_filter($this->parsers, static fn (DocumentParser $parser): bool =>
            $parser->type() === $type && $parser->supports($document)));

        return count($matches) === 1 ? $matches[0] : null;
    }
}
