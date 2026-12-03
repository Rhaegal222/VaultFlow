<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use Smalot\PdfParser\Document;
use Smalot\PdfParser\Element;
use Smalot\PdfParser\Element\ElementArray;
use Smalot\PdfParser\Element\ElementMissing;
use Smalot\PdfParser\Header;
use Smalot\PdfParser\PDFObject;

/** Test-only checks for the fixed, single-page CPDF output, not an arbitrary PDF sanitizer. */
final class CanonicalPdfObjectOracle
{
    private const KEYS = [
        'Catalog' => ['Type', 'Pages', 'Outlines'],
        'Pages' => ['Type', 'Kids', 'Count', 'Resources', 'MediaBox'],
        'Page' => ['Type', 'Parent', 'MediaBox', 'Contents', 'Resources'],
        'Outlines' => ['Type', 'Count'],
        'Font' => ['Type', 'Subtype', 'Name', 'BaseFont', 'Encoding'],
        'ExtGState' => ['Type', 'CA', 'ca', 'BM'],
        'Info' => ['Title', 'Author', 'Subject', 'Keywords', 'Creator', 'Producer', 'CreationDate', 'ModDate'],
        'Stream' => ['Length', 'Filter'],
    ];

    public static function verify(Document $document, array $hidden): string
    {
        $objects = $document->getObjects();
        if (count($objects) < 1 || count($objects) > 128) {
            self::invalid();
        }
        $known = [];
        foreach ($objects as $object) {
            if (! $object instanceof PDFObject || ! $object->getHeader() instanceof Header) {
                self::invalid();
            }
            $known[spl_object_id($object)] = $object;
        }
        $info = $document->getTrailer()->get('Info');
        if (! $info instanceof PDFObject || ! isset($known[spl_object_id($info)])) {
            self::invalid();
        }
        $contents = [];
        $procsets = [];
        $pages = 0;
        foreach ($known as $object) {
            $header = $object->getHeader();
            $type = self::type($header);
            if ($type === 'Page') {
                $pages++;
                $value = $header->get('Contents');
                $refs = $value instanceof ElementArray ? $value->getContent() : [$value];
                foreach ($refs as $ref) {
                    if (! $ref instanceof PDFObject || ! isset($known[spl_object_id($ref)])) {
                        self::invalid();
                    }
                    $contents[spl_object_id($ref)] = true;
                }
            }
            if (in_array($type, ['Page', 'Pages'], true) && $header->has('Resources')) {
                $resources = $header->get('Resources');
                if (! $resources instanceof Header) {
                    self::invalid();
                }
                if ($resources->has('ProcSet')) {
                    $ref = $resources->get('ProcSet');
                    if (! $ref instanceof PDFObject || ! isset($known[spl_object_id($ref)])) {
                        self::invalid();
                    }
                    $procsets[spl_object_id($ref)] = true;
                }
            }
        }
        if ($pages !== 1 || count($contents) !== 1) {
            self::invalid();
        }
        $budget = 4096;
        $decodedBytes = 0;
        $pageStream = null;
        foreach ($known as $id => $object) {
            $header = $object->getHeader();
            $type = self::type($header);
            $stream = $object->getContent() ?? '';
            $decodedBytes += strlen($stream);
            if ($decodedBytes > 65536) {
                self::invalid();
            }
            if (isset($contents[$id])) {
                if ($type !== '' || $stream === '' || ! $header->has('Length')
                    || preg_match('/\A[\x09\x0A\x0D\x20-\x7E]+\z/D', $stream) !== 1
                    || ($header->has('Filter') && $header->get('Filter')->getContent() !== 'FlateDecode')) {
                    self::invalid();
                }
                self::noMarkers($stream, $hidden);
                $pageStream = $stream;
                $type = 'Stream';
            } elseif ($stream !== '' || $header->has('Length')) {
                self::invalid();
            } elseif ($object === $info) {
                if ($type !== '') {
                    self::invalid();
                }
                $type = 'Info';
            } elseif (isset($procsets[$id])) {
                if ($type !== '') {
                    self::invalid();
                }
                $type = 'ProcSet';
            } elseif (! in_array($type, ['Catalog', 'Pages', 'Page', 'Outlines', 'Font', 'ExtGState'], true)) {
                self::invalid();
            }
            self::header($header, $type, $known, $hidden, $budget, 0);
        }
        if ($pageStream === null) {
            self::invalid();
        }

        return $pageStream;
    }

    private static function type(Header $header): string
    {
        if (! $header->has('Type')) {
            return '';
        }
        $element = $header->get('Type');
        if (! $element instanceof Element || ! is_string($element->getContent())) {
            self::invalid();
        }

        return $element->getContent();
    }

    private static function header(Header $header, string $role, array $known, array $hidden, int &$budget, int $depth): void
    {
        foreach ($header->getElements() as $key => $value) {
            $allowed = match ($role) {
                'Resources' => in_array($key, ['ProcSet', 'Font', 'ExtGState'], true),
                'FontMap' => is_string($key) && preg_match('/\AF[0-9]+\z/D', $key) === 1,
                'StateMap' => is_string($key) && preg_match('/\AGS[0-9]+\z/D', $key) === 1,
                'ProcSet' => is_int($key) && $value instanceof Element
                    && in_array($value->getContent(), ['PDF', 'Text', 'ImageB', 'ImageC', 'ImageI'], true),
                default => in_array($key, self::KEYS[$role] ?? [], true),
            };
            if (! $allowed) {
                self::invalid();
            }
            $nestedRole = match (true) {
                $key === 'Resources' => 'Resources',
                $role === 'Resources' && $key === 'Font' => 'FontMap',
                $role === 'Resources' && $key === 'ExtGState' => 'StateMap',
                default => '',
            };
            self::value($value, $nestedRole, $known, $hidden, $budget, $depth + 1);
        }
    }

    private static function value(mixed $value, string $role, array $known, array $hidden, int &$budget, int $depth): void
    {
        if (--$budget < 0 || $depth > 16) {
            self::invalid();
        }
        if ($value instanceof PDFObject) {
            if (! isset($known[spl_object_id($value)])) {
                self::invalid();
            }
        } elseif ($value instanceof Header) {
            if ($role === '') {
                self::invalid();
            }
            self::header($value, $role, $known, $hidden, $budget, $depth);
        } elseif ($value instanceof ElementArray) {
            foreach ($value->getContent() as $child) {
                self::value($child, '', $known, $hidden, $budget, $depth + 1);
            }
        } elseif ($value instanceof Element && ! $value instanceof ElementMissing) {
            $scalar = $value->getContent();
            if (is_string($scalar)) {
                self::noMarkers($scalar, $hidden);
            }
        } else {
            self::invalid();
        }
    }

    private static function noMarkers(string $value, array $hidden): void
    {
        foreach ($hidden as $marker) {
            if ($marker === '' || str_contains($value, $marker)) {
                self::invalid();
            }
        }
    }

    private static function invalid(): never
    {
        throw new RuntimeException('Unexpected technical PDF object structure or decoded content.');
    }
}
