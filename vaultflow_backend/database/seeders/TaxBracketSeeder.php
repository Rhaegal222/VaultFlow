<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Seeds the Italian IRPEF brackets served by ReferenceDataController::taxBrackets.
 *
 * Mirrors the ITALIAN_TAX_BRACKETS constant hardcoded in
 * vaultflow_frontend/src/features/tax/domain/types.ts — this table is what
 * lets that value be updated without a frontend release.
 */
class TaxBracketSeeder extends Seeder
{
    public function run(): void
    {
        $brackets = [
            ['country' => 'IT', 'year' => 2024, 'min_income' => 0, 'max_income' => 28000, 'rate' => 0.23, 'base_tax' => 0, 'bracket_order' => 1],
            ['country' => 'IT', 'year' => 2024, 'min_income' => 28000, 'max_income' => 50000, 'rate' => 0.35, 'base_tax' => 6440, 'bracket_order' => 2],
            ['country' => 'IT', 'year' => 2024, 'min_income' => 50000, 'max_income' => null, 'rate' => 0.43, 'base_tax' => 14140, 'bracket_order' => 3],
        ];

        foreach ($brackets as $bracket) {
            DB::table('tax_brackets')->updateOrInsert(
                [
                    'country' => $bracket['country'],
                    'year' => $bracket['year'],
                    'bracket_order' => $bracket['bracket_order'],
                ],
                $bracket + [
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]
            );
        }
    }
}
