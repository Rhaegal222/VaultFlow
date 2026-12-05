<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Accounting\HeldRevisionDispositionRules;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class HeldRevisionDispositionRulesTest extends TestCase
{
    private function scenario(): array
    {
        $new = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
        $old = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
        $posting = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
        $correction = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';
        $proof = ['source_row_id' => $old, 'canonical_row_id' => $old,
            'original_posting_id' => $posting, 'correction_id' => $correction];
        return [$new, $old, $proof];
    }

    public function test_unambiguous_unmatched_dispositions_and_positive_nonposting_requirement(): void
    {
        [$new, $old] = $this->scenario();
        $expected = [$new => ['new_event', 'non_posting_evidence'], $old => ['retired_unconsumed', 'corrected_consumed']];
        $rows = [$new => ['import_id' => 'new', 'amount_minor' => '17', 'signature_count' => 1],
            $old => ['import_id' => 'old', 'amount_minor' => '19', 'signature_count' => 1]];
        $aliases = [$new => [$new], $old => [$old]];
        $items = [['row_id' => $new, 'code' => 'new_event', 'reason' => 'Synthetic event', 'proof' => null],
            ['row_id' => $old, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic retirement', 'proof' => null]];
        $rules = new HeldRevisionDispositionRules();
        $rules->check($expected, $items, $rows, $aliases, [], [], [], []);
        self::assertTrue(true);
        foreach ([
            fn () => $rules->check($expected, [$items[0]], $rows, $aliases, [], [], [], []),
            fn () => $rules->check($expected, [array_replace($items[0], ['code' => 'non_posting_evidence']), $items[1]], $rows, $aliases, [], [], [], []),
            fn () => $rules->check($expected, $items, array_replace($rows, [$new => array_replace($rows[$new], ['signature_count' => 2])]), $aliases, [], [], [], []),
            fn () => $rules->check($expected, $items, $rows, array_replace($aliases, [$old => [$old, $new]]), [], [], [], []),
            fn () => $rules->check($expected, $items, $rows, $aliases, [$old => []], [], [], []),
            fn () => $rules->check($expected, $items, $rows, $aliases, [], [$new => true], [], []),
            fn () => $rules->check($expected, $items, $rows, $aliases, [], [], ['old' => true], []),
        ] as $invalid) {
            $this->reject($invalid);
        }
    }

    public function test_corrected_disposition_requires_exact_direct_and_alias_proof(): void
    {
        [$new, $old, $proof] = $this->scenario();
        $expected = [$old => ['retired_unconsumed', 'corrected_consumed']];
        $items = [['row_id' => $old, 'code' => 'corrected_consumed', 'reason' => 'Synthetic correction', 'proof' => $proof]];
        $rows = [$old => ['import_id' => 'old', 'amount_minor' => '19', 'signature_count' => 1]];
        $aliases = [$old => [$old]];
        $fact = ['original_posting_id' => $proof['original_posting_id'], 'correction_id' => $proof['correction_id'],
            'basis' => 'source_invalidated', 'inverse_verified' => true, 'source_membership' => 'all_posting_sources_in_scope',
            'source_count' => 1, 'covered_source_count' => 1, 'disposition_authority' => false];
        $evidence = ['disposition_authority' => false, 'consumed_sources' => [$proof], 'correction_evidence' => [$fact]];
        $rules = new HeldRevisionDispositionRules();
        $rules->check($expected, $items, $rows, $aliases, [$old => $proof], [], [], $evidence);
        self::assertTrue(true);
        foreach ([
            fn () => $rules->check($expected, $items, $rows, [$old => [$old, $new]], [$old => $proof], [], [], $evidence),
            fn () => $rules->check($expected, $items, $rows, $aliases, [$old => $proof], [], [], array_replace($evidence, ['consumed_sources' => []])),
            fn () => $rules->check($expected, $items, $rows, $aliases, [$old => $proof], [], [], array_replace($evidence, ['correction_evidence' => [array_replace($fact, ['covered_source_count' => 0])]])),
        ] as $invalid) {
            $this->reject($invalid);
        }
    }

    private function reject(\Closure $check): void
    {
        try {
            $check();
            self::fail('Unsupported disposition accepted.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }
}
