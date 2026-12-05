<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;
use JsonException;

/** Bounded JSON decoder preserving numeric lexemes and rejecting duplicate object keys. */
final class ExactProviderJsonDecoder
{
    private int $offset = 0;
    private int $nodes = 0;

    private function __construct(private readonly string $json) {}

    /** @return array<string|int,mixed> */
    public static function decode(string $json): array
    {
        if (strlen($json) > 4194304 || ! json_validate($json, 32)) {
            throw new InvalidArgumentException('Invalid provider JSON.');
        }
        $parser = new self($json);
        $result = $parser->value();
        if (! is_array($result)) {
            throw new InvalidArgumentException('Provider JSON must be structured.');
        }

        return $result;
    }

    private function value(): mixed
    {
        if (++$this->nodes > 100000) {
            throw new InvalidArgumentException('Provider JSON node bound exceeded.');
        }
        $this->skipWhitespace();
        $first = $this->json[$this->offset];
        if ($first === '{' || $first === '[') {
            return $this->collection($first === '{');
        }
        if ($first === '"') {
            return $this->string();
        }
        foreach (['true' => true, 'false' => false, 'null' => null] as $token => $value) {
            if (substr($this->json, $this->offset, strlen($token)) === $token) {
                $this->offset += strlen($token);

                return $value;
            }
        }
        if (preg_match('/\G-?(?:0|[1-9][0-9]*)(?:[.][0-9]+)?(?:[eE][+-]?[0-9]+)?/', $this->json, $match, 0, $this->offset) !== 1) {
            throw new InvalidArgumentException('Invalid provider JSON token.');
        }
        $this->offset += strlen($match[0]);

        return new ExactJsonNumber($match[0]);
    }

    private function collection(bool $object): array
    {
        $end = $object ? '}' : ']';
        $result = [];
        $this->offset++;
        $this->skipWhitespace();
        if ($this->json[$this->offset] === $end) {
            $this->offset++;

            return $result;
        }
        do {
            $this->skipWhitespace();
            if ($object) {
                $key = $this->string();
                if (array_key_exists($key, $result)) {
                    throw new InvalidArgumentException('Duplicate provider JSON object key.');
                }
                $this->skipWhitespace();
                $this->offset++; // colon, already syntax-validated
                $result[$key] = $this->value();
            } else {
                $result[] = $this->value();
            }
            $this->skipWhitespace();
            $delimiter = $this->json[$this->offset++];
        } while ($delimiter === ',');

        return $result;
    }

    /** Decode one validated JSON string, including escaped unicode. */
    private function string(): string
    {
        $start = $this->offset++;
        while ($this->offset < strlen($this->json)) {
            $char = $this->json[$this->offset++];
            if ($char === '\\') {
                $this->offset++;
            } elseif ($char === '"') {
                try {
                    return json_decode(substr($this->json, $start, $this->offset - $start), true, 2, JSON_THROW_ON_ERROR);
                } catch (JsonException) {
                    throw new InvalidArgumentException('Invalid provider JSON string.');
                }
            }
        }

        throw new InvalidArgumentException('Unterminated provider JSON string.');
    }

    private function skipWhitespace(): void
    {
        $this->offset += strspn($this->json, " \t\r\n", $this->offset);
    }
}
