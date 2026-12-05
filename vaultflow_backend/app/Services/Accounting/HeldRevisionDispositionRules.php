<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use Illuminate\Validation\ValidationException;

/** Conservative disposition checks, not an authority or persistence boundary. */
final class HeldRevisionDispositionRules
{
    public function check(array $expected, array $dispositions, array $rows, array $aliases,
        array $reservations, array $transferRows, array $attestedImports, array $evidence): void
    {
        if (! array_is_list($dispositions) || count($dispositions) !== count($expected)) {
            $this->fail();
        }
        foreach ($dispositions as $entry) {
            if (! is_array($entry) || count($entry) !== 4
                || ! is_string($entry['row_id'] ?? null) || ! is_string($entry['code'] ?? null)
                || ! is_string($entry['reason'] ?? null) || trim($entry['reason']) === ''
                || strlen($entry['reason']) > 4000 || ! mb_check_encoding($entry['reason'], 'UTF-8')
                || mb_strlen($entry['reason']) > 1000 || ! array_key_exists('proof', $entry)) {
                $this->fail();
            }
            $id = $entry['row_id'];
            $code = $entry['code'];
            $row = $rows[$id] ?? null;
            if ($row === null || ! isset($expected[$id]) || ! in_array($code, $expected[$id], true)) {
                $this->fail();
            }
            unset($expected[$id]);
            if ($code === 'non_posting_evidence') {
                // There is no authenticated affirmative nonposting evidence
                // contract on this pin. A reason or absence of a posting is
                // not sufficient. Do not silently classify a financial row.
                $this->fail();
            }
            $component = $aliases[$id] ?? null;
            if (! is_array($component) || ! in_array($id, $component, true)) {
                $this->fail();
            }
            if ($code === 'corrected_consumed') {
                if (! is_array($entry['proof'])) {
                    $this->fail();
                }
                $checker = new HeldRevisionCorrectionProof();
                $checker->assertDirectMatch($id, $entry['proof'], $evidence);
                // A related row without its own matching reservation is held.
                // Do not translate an alias into a different direct proof.
                foreach ($component as $alias) {
                    $reservation = $reservations[$alias] ?? null;
                    if ($reservation === null
                        || $reservation['original_posting_id'] !== $entry['proof']['original_posting_id']
                        || $reservation['correction_id'] !== $entry['proof']['correction_id']) {
                        $this->fail();
                    }
                }
                continue;
            }
            if (! in_array($code, ['new_event', 'retired_unconsumed'], true)
                || $entry['proof'] !== null || count($component) !== 1
                || isset($reservations[$id]) || isset($transferRows[$id])
                || isset($attestedImports[$row['import_id']])) {
                $this->fail();
            }
            if ($code === 'new_event') {
                // Explicit unmatched review is necessary but a duplicate
                // signature is ambiguous, not proof of an independent event.
                if ($row['amount_minor'] === '0' || ($row['signature_count'] ?? null) !== 1) {
                    $this->fail();
                }
            }
        }
        if ($expected !== []) {
            $this->fail();
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'Unresolved or unsupported revision disposition evidence.']);
    }
}
