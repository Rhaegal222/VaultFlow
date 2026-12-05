<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Reconciliation\StatementRevisionActivationProofV2 as Proof;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StatementRevisionActivationProofV2Test extends TestCase
{
    private static function id(int $n): string
    {
        return sprintf('a0000000-0000-4000-8000-%012d', $n);
    }

    private static function row(int $n): array
    {
        return ['row_id' => self::id($n), 'code' => 'corrected_consumed', 'reason' => ' Synthetic proof ',
            'proof' => ['source_row_id' => self::id($n), 'canonical_row_id' => self::id($n + 10),
                'original_posting_id' => self::id(100), 'correction_id' => self::id(101)]];
    }

    private static function fact(int $n = 100): array
    {
        return ['original_posting_id' => self::id($n), 'correction_id' => self::id($n + 1),
            'basis' => 'transfer_reversed', 'inverse_verified' => true, 'source_membership' => 'all_posting_sources_in_scope',
            'source_count' => 2, 'covered_source_count' => 2, 'disposition_authority' => false];
    }

    private static function args(?array $facts): array
    {
        return [7, self::id(1), self::id(2), self::id(3), 2, self::id(4), str_repeat('a', 64),
            str_repeat('b', 64), str_repeat('c', 64), $facts];
    }

    public function test_two_rows_can_reference_same_pair_and_normalize_order(): void
    {
        $a = self::row(1);
        $b = self::row(2);
        $reordered = array_reverse($b, true);
        $reordered['proof'] = array_reverse($b['proof'], true);
        $expected = [$a, $b];
        $expected[0]['reason'] = $expected[1]['reason'] = 'Synthetic proof';
        self::assertSame($expected, Proof::dispositions([$reordered, $a]));
        self::assertSame($expected, Proof::dispositions([$a, $b]));
    }

    public function test_disposition_shape_fails_closed(): void
    {
        $a = self::row(1);
        $wrong = $a;
        $wrong['proof']['source_row_id'] = self::id(2);
        $foreignShape = $a;
        $foreignShape['proof']['correction_id'] = strtoupper(self::id(101));
        $samePosting = $a;
        $samePosting['proof']['correction_id'] = $samePosting['proof']['original_posting_id'];
        foreach ([[$a, $a], [$wrong], [$foreignShape], [$samePosting], [array_replace($a, ['proof' => null])],
            [array_replace($a, ['code' => 'retired_unconsumed'])], [array_replace($a, ['authority' => true])],
            [array_replace($a, ['reason' => ' '])], [array_replace($a, ['reason' => str_repeat('é', 1001)])],
            [array_replace($a, ['reason' => "\xff"])], [array_diff_key($a, ['proof' => true])]] as $input) {
            $this->reject(fn () => Proof::dispositions($input));
        }
        $unconsumed = array_replace($a, ['code' => 'retired_unconsumed', 'proof' => null]);
        self::assertNull(Proof::dispositions([$unconsumed])[0]['proof']);
    }

    public function test_digest_matches_independent_preimage_and_changes_with_pins(): void
    {
        $a = self::fact();
        $b = self::fact(102);
        $args = self::args([$b, array_reverse($a, true)]);
        $expected = hash('sha256', json_encode([2, 'held_revision_correction_proof', 7, self::id(1), self::id(2),
            self::id(3), 2, self::id(4), str_repeat('a', 64), str_repeat('b', 64), str_repeat('c', 64), [$a, $b]], JSON_THROW_ON_ERROR));
        self::assertSame($expected, Proof::digest(...$args));
        self::assertSame($expected, Proof::digest(...self::args([$a, $b])));
        self::assertNotSame($expected, Proof::digest(...array_replace($args, [8 => str_repeat('d', 64)])));
        self::assertNotSame($expected, Proof::digest(...array_replace($args, [0 => 8])));
        self::assertNotSame($expected, Proof::digest(...self::args([])));
    }

    public function test_unknown_partial_malformed_or_duplicate_facts_are_refused(): void
    {
        $a = self::fact();
        foreach ([null, [$a, $a], [array_replace($a, ['source_membership' => 'incomplete_posting_source_scope'])],
            [array_replace($a, ['covered_source_count' => 1])], [array_replace($a, ['source_count' => '2'])],
            [array_replace($a, ['inverse_verified' => false])], [array_replace($a, ['disposition_authority' => true])],
            [array_replace($a, ['basis' => 'unknown'])], [array_replace($a, ['extra' => true])],
            [$a, array_replace(self::fact(102), ['correction_id' => $a['correction_id']])]] as $input) {
            $this->reject(fn () => Proof::digest(...self::args($input)));
        }
        $this->reject(fn () => Proof::digest(...array_replace(self::args([$a]), [7 => 'invalid'])));
    }

    public function test_referenced_pairs_must_exist_without_overcounting_sources(): void
    {
        $a = self::row(1);
        $b = self::row(2);
        $fact = self::fact();
        Proof::assertReferencedPairs([$a, $b], [$fact, self::fact(102)]);
        self::assertTrue(true);
        Proof::assertReferencedPairs([], [$fact]);
        self::assertTrue(true);
        $this->reject(fn () => Proof::assertReferencedPairs([$a], []));
        $this->reject(fn () => Proof::assertReferencedPairs([$a], [self::fact(102)]));
        $wrong = $fact;
        $wrong['correction_id'] = self::id(105);
        $this->reject(fn () => Proof::assertReferencedPairs([$a], [$wrong]));
        $this->reject(fn () => Proof::assertReferencedPairs([$a, $b, self::row(3)], [$fact]));
        $this->reject(fn () => Proof::assertReferencedPairs([$a], [$fact, $fact]));
    }

    private function reject(\Closure $callback): void
    {
        try {
            $callback();
            self::fail('Malformed proof accepted.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }
    }
}
