<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use Smalot\PdfParser\Document;
use Smalot\PdfParser\Element\ElementArray;
use Smalot\PdfParser\Element\ElementName;
use Smalot\PdfParser\Element\ElementNumeric;
use Smalot\PdfParser\Header;
use Smalot\PdfParser\PDFObject;

/** Test-only validation of roles and resource values for one fixed CPDF page. */
final class CanonicalPdfResourceOracle
{
    public static function verify(Document $document, array $used): void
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
            $known[spl_object_id($object)] = true;
        }

        $trailer = $document->getTrailer();
        // This is the parser's trailer projection, not a raw trailer audit.
        foreach (array_keys($trailer->getElements()) as $key) {
            if (! in_array($key, ['Root', 'Info', 'Size', 'Id'], true)) {
                self::invalid();
            }
        }
        self::number($trailer->get('Size'), (float) (count($objects) + 1));
        $root = self::ref($trailer->get('Root'), 'Catalog', $known);
        $info = self::ref($trailer->get('Info'), null, $known);
        $pages = self::ref($root->get('Pages'), 'Pages', $known);
        self::number($pages->get('Count'), 1.0);
        $kids = $pages->get('Kids');
        if (! $kids instanceof ElementArray || count($kids->getContent()) !== 1) {
            self::invalid();
        }
        $page = self::ref(array_values($kids->getContent())[0], 'Page', $known);
        if (self::ref($page->get('Parent'), 'Pages', $known) !== $pages) {
            self::invalid();
        }
        $contents = $page->get('Contents');
        if ($contents instanceof ElementArray) {
            $refs = $contents->getContent();
            if (count($refs) !== 1) {
                self::invalid();
            }
            $contents = array_values($refs)[0];
        }
        $stream = self::ref($contents, null, $known);
        if ($stream === $info || ! $stream->getHeader()->has('Length')) {
            self::invalid();
        }
        $inventory = [];
        foreach ([$root, $info, $pages, $page, $stream] as $object) {
            self::claim($object, $inventory);
        }
        if ($root->getHeader()->has('Outlines')) {
            $outlines = self::ref($root->get('Outlines'), 'Outlines', $known);
            self::number($outlines->get('Count'), 0.0);
            self::claim($outlines, $inventory);
        }

        // The fixed renderer has one resource dictionary, inherited or local.
        $local = $page->getHeader()->has('Resources');
        $inherited = $pages->getHeader()->has('Resources');
        if ($local === $inherited) {
            self::invalid();
        }
        $resources = ($local ? $page : $pages)->get('Resources');
        if (! $resources instanceof Header) {
            self::invalid();
        }
        if ($resources->has('ProcSet')) {
            $proc = self::ref($resources->get('ProcSet'), null, $known);
            if ($proc === $info || $proc === $stream) {
                self::invalid();
            }
            self::claim($proc, $inventory);
        }

        $fonts = self::map($resources, 'Font');
        $states = self::map($resources, 'ExtGState');
        $usedFonts = $used['fonts'];
        $usedStates = $used['states'];
        if ($usedFonts === [] || array_diff($usedFonts, array_keys($fonts)) !== []
            || array_diff($usedStates, array_keys($states)) !== []) {
            self::invalid();
        }
        foreach ($fonts as $label => $value) {
            $font = self::ref($value, 'Font', $known);
            self::claim($font, $inventory);
            self::name($font->get('Subtype'), 'Type1');
            $base = $font->get('BaseFont');
            // CPDF can initialize its default Helvetica resource; only Courier
            // may actually be selected by the technical dossier stream.
            if (! $base instanceof ElementName
                || ! in_array($base->getContent(), ['Courier', 'Helvetica'], true)
                || (in_array($label, $usedFonts, true) && $base->getContent() !== 'Courier')) {
                self::invalid();
            }
            if ($font->getHeader()->has('Name')) {
                self::name($font->get('Name'), $label);
            }
            if ($font->getHeader()->has('Encoding')) {
                self::name($font->get('Encoding'), 'WinAnsiEncoding');
            }
        }
        foreach ($states as $value) {
            $state = self::ref($value, 'ExtGState', $known);
            self::claim($state, $inventory);
            self::name($state->get('BM'), 'Normal');
            foreach (['CA', 'ca'] as $key) {
                if ($state->getHeader()->has($key)) {
                    self::number($state->get($key), 1.0);
                }
            }
        }
        // Every parser-visible indirect object must occupy exactly one approved
        // structural role. Parent reciprocity is checked above, not a new role.
        if (count($known) !== count($objects) || array_diff_key($known, $inventory) !== []
            || array_diff_key($inventory, $known) !== []) {
            self::invalid();
        }
    }

    private static function claim(PDFObject $object, array &$inventory): void
    {
        $id = spl_object_id($object);
        if (isset($inventory[$id])) {
            self::invalid();
        }
        $inventory[$id] = true;
    }

    private static function map(Header $resources, string $key): array
    {
        if (! $resources->has($key)) {
            return [];
        }
        $map = $resources->get($key);
        if (! $map instanceof Header) {
            self::invalid();
        }

        return $map->getElements();
    }

    private static function ref(mixed $value, ?string $type, array $known): PDFObject
    {
        if (! $value instanceof PDFObject || ! isset($known[spl_object_id($value)])) {
            self::invalid();
        }
        if ($type === null) {
            if ($value->getHeader()->has('Type')) {
                self::invalid();
            }
        } else {
            self::name($value->get('Type'), $type);
        }

        return $value;
    }

    private static function name(mixed $value, string $expected): void
    {
        if (! $value instanceof ElementName || $value->getContent() !== $expected) {
            self::invalid();
        }
    }

    private static function number(mixed $value, float $expected): void
    {
        if (! $value instanceof ElementNumeric || $value->getContent() !== $expected) {
            self::invalid();
        }
    }

    private static function invalid(): never
    {
        throw new RuntimeException('Unexpected technical PDF role or resource value.');
    }
}
