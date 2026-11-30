<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Diagnostic-only snapshot contract. Caller declarations do not authenticate
 * instruments, source identity, knowledge time, recording time or causality.
 */
final class DeclaredBacktestSnapshot
{
    /** @return array{bars: array, prefixes: array, known: array, opens: array} */
    public function prefixes(array $evidence, DateTimeImmutable $recordedCutoff): array
    {
        if (! array_is_list($evidence) || count($evidence) < 2) {
            throw new InvalidArgumentException('Invalid declared bar sequence.');
        }
        $bars = $prefixes = $known = $opens = [];
        $previousClose = null;
        $previousDay = '';
        $latestKnown = null;
        $identity = null;
        $digest = hash('sha256', 'vaultflow:declared-backtest-prefix:v1');
        foreach ($evidence as $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Invalid declared bar.');
            }
            foreach (['instrument', 'source', 'revision'] as $field) {
                if (! is_string($row[$field] ?? null) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $row[$field])) {
                    throw new InvalidArgumentException('Missing declared bar identity.');
                }
            }
            $pair = [$row['instrument'], $row['source']];
            $identity ??= $pair;
            if ($pair !== $identity) {
                throw new InvalidArgumentException('Mixed declared source or instrument.');
            }
            $day = $row['date'] ?? null;
            if (! is_string($day) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)
                || ! checkdate((int) substr($day, 5, 2), (int) substr($day, 8, 2), (int) substr($day, 0, 4))
                || $day <= $previousDay) {
                throw new InvalidArgumentException('Invalid declared bar date.');
            }
            foreach (['open_cents', 'close_cents'] as $field) {
                if (! is_int($row[$field] ?? null) || $row[$field] <= 0) {
                    throw new InvalidArgumentException('Invalid declared price.');
                }
            }
            foreach (['open_at', 'close_at', 'known_at', 'recorded_at'] as $field) {
                if (! ($row[$field] ?? null) instanceof DateTimeImmutable) {
                    throw new InvalidArgumentException('Missing declared bar timestamp.');
                }
            }
            $open = $row['open_at'];
            $close = $row['close_at'];
            $observed = $row['known_at'];
            $recorded = $row['recorded_at'];
            if ($open >= $close || ($previousClose !== null && $previousClose >= $open)
                || $close > $observed || $observed > $recorded || $recorded > $recordedCutoff) {
                throw new InvalidArgumentException('Invalid declared bar chronology.');
            }
            $latestKnown = $latestKnown === null || $latestKnown < $observed ? $observed : $latestKnown;
            $bar = ['date' => $day, 'open_cents' => $row['open_cents'], 'close_cents' => $row['close_cents']];
            $digest = hash('sha256', json_encode([$digest, $pair, $row['revision'], $bar,
                self::stamp($open), self::stamp($close), self::stamp($observed), self::stamp($recorded)], JSON_THROW_ON_ERROR));
            $bars[] = $bar;
            $prefixes[] = $digest;
            $known[] = $latestKnown;
            $opens[] = $open;
            $previousClose = $close;
            $previousDay = $day;
        }

        return compact('bars', 'prefixes', 'known', 'opens');
    }

    public function inspect(array $evidence, array $signalEvidence, DateTimeImmutable $recordedCutoff): array
    {
        $series = $this->prefixes($evidence, $recordedCutoff);
        $signals = $pinned = [];
        foreach ($signalEvidence as $index => $signal) {
            if (! is_int($index) || $index < 0 || ! isset($series['opens'][$index + 1])
                || ! is_array($signal) || ! in_array($signal['signal'] ?? null, ['HOLD', 'ENTER_LONG', 'EXIT_LONG'], true)
                || ! ($signal['cutoff'] ?? null) instanceof DateTimeImmutable
                || ! ($signal['valid_until'] ?? null) instanceof DateTimeImmutable
                || ! is_string($signal['prefix_digest'] ?? null)
                || ! hash_equals($series['prefixes'][$index], $signal['prefix_digest'])) {
                throw new InvalidArgumentException('Invalid declared signal identity or prefix.');
            }
            $cutoff = $signal['cutoff'];
            $nextOpen = $series['opens'][$index + 1];
            if ($cutoff < $series['known'][$index] || $cutoff >= $nextOpen
                || $nextOpen > $signal['valid_until'] || $cutoff > $recordedCutoff) {
                throw new InvalidArgumentException('Declared signal outside available evidence window.');
            }
            $signals[$index] = $signal['signal'];
            $pinned[$index] = [$signal['signal'], self::stamp($cutoff), self::stamp($signal['valid_until']), $signal['prefix_digest']];
        }
        ksort($signals, SORT_NUMERIC);
        ksort($pinned, SORT_NUMERIC);
        $digest = hash('sha256', json_encode(['schema' => 1, 'recorded_cutoff' => self::stamp($recordedCutoff),
            'last_prefix' => $series['prefixes'][count($series['prefixes']) - 1], 'signals' => $pinned], JSON_THROW_ON_ERROR));

        return ['bars' => $series['bars'], 'signals' => $signals, 'digest' => $digest];
    }

    private static function stamp(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }
}
