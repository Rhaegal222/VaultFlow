<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Strategies;

use Illuminate\Support\Str;

/** Structural import preview only. No account/fund lookup, persistence, approval or execution. */
final class StrategyDefinitionImportExportService
{
    public function importPreview(string $json): array
    {
        $definition = StrategyPortableDefinition::parse($json);
        $steps = [];
        foreach ($definition->steps as $index => $step) {
            $steps[] = [
                'draft_step_id' => (string) Str::uuid(),
                'order' => $index + 1,
                'portable_step' => $step,
                'completion_status' => 'not_started',
                'resource_mapping_status' => 'unresolved',
            ];
        }

        return [
            'schema' => 'strategy_import_preview.v1',
            'draft_id' => (string) Str::uuid(),
            'definition_digest' => hash('sha256', $definition->export()),
            'status' => 'held',
            'steps' => $steps,
            'owned_resources_verified' => false,
            'persisted' => false,
            'approved' => false,
            'action_authority' => false,
        ];
    }

    public function exportPortable(StrategyPortableDefinition $definition): string
    {
        return $definition->export();
    }
}
