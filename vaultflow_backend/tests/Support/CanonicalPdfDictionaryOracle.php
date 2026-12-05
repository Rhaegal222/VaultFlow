<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/** Lexical assertions for nonstream objects of the fixed CPDF test fixture only. */
final class CanonicalPdfDictionaryOracle
{
    private const INFO = ['Title', 'Author', 'Subject', 'Keywords', 'Creator', 'Producer', 'CreationDate', 'ModDate'];

    private int $offset = 0;

    private int $budget = 4096;

    private function __construct(private readonly string $body, private readonly array $ids) {}

    public static function verify(string $body, array $ids, bool $info): void
    {
        if (strlen($body) > 65536) {
            self::invalid();
        }
        $oracle = new self($body, $ids);
        $oracle->space();
        if (! $info && $oracle->take('[')) {
            $oracle->arrayValues('name', 1);
        } else {
            $oracle->dictionary($info ? 'info' : 'object', 1);
        }
        $oracle->space();
        if ($oracle->offset !== strlen($body)) {
            self::invalid();
        }
    }

    private function dictionary(string $role, int $depth): void
    {
        $this->step($depth);
        $this->space();
        if (! $this->take('<<')) {
            self::invalid();
        }
        $seen = [];
        while (true) {
            $this->space();
            if ($this->take('>>')) {
                return;
            }
            $key = $this->name();
            if (isset($seen[$key])) {
                self::invalid();
            }
            $seen[$key] = true;
            $this->step($depth);
            if ($role === 'info') {
                if (! in_array($key, self::INFO, true)) {
                    self::invalid();
                }
                $this->literal();
            } elseif ($role === 'resources') {
                match ($key) {
                    'ProcSet' => $this->reference(),
                    'Font' => $this->dictionary('fonts', $depth + 1),
                    'ExtGState' => $this->dictionary('states', $depth + 1),
                    default => self::invalid(),
                };
            } elseif ($role === 'fonts' || $role === 'states') {
                if (preg_match($role === 'fonts' ? '/\AF[1-9][0-9]?\z/D' : '/\AGS[1-9][0-9]?\z/D', $key) !== 1) {
                    self::invalid();
                }
                $this->reference();
            } else {
                match ($key) {
                    'Type', 'Subtype', 'Name', 'BaseFont', 'Encoding', 'BM' => $this->name(),
                    'Pages', 'Parent', 'Outlines' => $this->reference(),
                    'Kids' => $this->requiredArray('ref', $depth + 1),
                    'Contents' => $this->contents($depth + 1),
                    'Resources' => $this->dictionary('resources', $depth + 1),
                    'MediaBox' => $this->requiredArray('number', $depth + 1),
                    'Count' => $this->number('count'),
                    'ca', 'CA' => $this->number('opacity'),
                    default => self::invalid(),
                };
            }
        }
    }

    private function contents(int $depth): void
    {
        $this->space();
        if ($this->take('[')) {
            $this->arrayValues('ref', $depth);
        } else {
            $this->reference();
        }
    }

    private function requiredArray(string $kind, int $depth): void
    {
        $this->space();
        if (! $this->take('[')) {
            self::invalid();
        }
        $this->arrayValues($kind, $depth);
    }

    private function arrayValues(string $kind, int $depth): void
    {
        $this->step($depth);
        $count = 0;
        while (true) {
            $this->space();
            if ($this->take(']')) {
                if (($kind === 'ref' && $count !== 1) || ($kind === 'number' && $count !== 4)
                    || ($kind === 'name' && ($count < 1 || $count > 5))) {
                    self::invalid();
                }

                return;
            }
            $this->step($depth);
            if (++$count > 5) {
                self::invalid();
            }
            match ($kind) {
                'ref' => $this->reference(),
                'number' => $this->number('coordinate'),
                'name' => $this->name(),
                default => self::invalid(),
            };
        }
    }

    private function name(): string
    {
        $this->space();
        // CPDF does not emit #escaped names in these object roles.
        if (preg_match('/\G\/([A-Za-z][A-Za-z0-9-]{0,63})(?=[ \t\r\n\/<>\[\]() ]|\z)/D', $this->body, $match, 0, $this->offset) !== 1) {
            self::invalid();
        }
        $this->offset += strlen($match[0]);

        return $match[1];
    }

    private function reference(): void
    {
        $this->space();
        if (preg_match('/\G([1-9][0-9]{0,2})[ \t\r\n]+0[ \t\r\n]+R(?=[ \t\r\n\/<>\[\]() ]|\z)/D', $this->body, $match, 0, $this->offset) !== 1
            || ! in_array($match[1].'_0', $this->ids, true)) {
            self::invalid();
        }
        $this->offset += strlen($match[0]);
    }

    private function number(string $kind): void
    {
        $this->space();
        if (preg_match('/\G(0|[1-9][0-9]{0,3})(?:\.([0-9]{1,3}))?(?=[ \t\r\n\/<>\[\]() ]|\z)/D', $this->body, $match, 0, $this->offset) !== 1) {
            self::invalid();
        }
        // Never use floating-point equality to qualify raw opacity or count.
        if (($kind === 'count' && ! in_array($match[0], ['0', '1'], true))
            || ($kind === 'opacity' && ($match[1] !== '1' || trim($match[2] ?? '', '0') !== ''))) {
            self::invalid();
        }
        $this->offset += strlen($match[0]);
    }

    private function literal(): void
    {
        $this->space();
        if (! $this->take('(')) {
            self::invalid();
        }
        $start = $this->offset;
        while ($this->offset < strlen($this->body) && $this->offset - $start <= 2048) {
            $byte = $this->body[$this->offset++];
            if ($byte === ')') {
                return;
            }
            if ($byte === '(') {
                self::invalid();
            }
            if ($byte === '\\') {
                if ($this->offset >= strlen($this->body)
                    || ! in_array($this->body[$this->offset++], ['(', ')', '\\', 'r'], true)) {
                    self::invalid();
                }
            }
        }
        self::invalid();
    }

    private function space(): void
    {
        $this->offset += strspn($this->body, " \t\r\n", $this->offset);
    }

    private function take(string $token): bool
    {
        if (substr($this->body, $this->offset, strlen($token)) !== $token) {
            return false;
        }
        $this->offset += strlen($token);

        return true;
    }

    private function step(int $depth): void
    {
        if (--$this->budget < 0 || $depth > 8) {
            self::invalid();
        }
    }

    private static function invalid(): never
    {
        throw new RuntimeException('Unexpected technical PDF dictionary grammar.');
    }
}
