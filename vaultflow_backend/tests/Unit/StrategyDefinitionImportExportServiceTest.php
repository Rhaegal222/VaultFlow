<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Strategies\StrategyDefinitionImportExportService;
use App\Services\FinancialPlanning\Strategies\StrategyPortableDefinition;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StrategyDefinitionImportExportServiceTest extends TestCase
{
    private function step(array $overrides = []): array
    {
        return array_replace([
            'step_key' => 'synthetic_a', 'type' => 'TRANSFER', 'amount_source' => 'CUSTOM',
            'custom_amount_minor' => '9007199254740993', 'currency' => 'EUR',
            'from_alias' => 'source_a', 'to_alias' => 'target_b', 'fund_alias' => null,
        ], $overrides);
    }

    private function json(array $steps, int $version = 1): string
    {
        return json_encode(['schema_version' => $version, 'steps' => $steps], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    public function test_inert_import_preserves_order_precision_and_fresh_local_draft_ids(): void
    {
        $json = $this->json([$this->step(), $this->step([
            'step_key' => 'synthetic_b', 'type' => 'CHECK', 'amount_source' => 'SURPLUS',
            'custom_amount_minor' => null, 'currency' => null, 'from_alias' => null, 'to_alias' => null,
        ])]);
        $service = new StrategyDefinitionImportExportService();
        $first = $service->importPreview($json);
        $second = $service->importPreview($json);
        self::assertSame([1, 2], array_column($first['steps'], 'order'));
        self::assertSame('9007199254740993', $first['steps'][0]['portable_step']['custom_amount_minor']);
        self::assertSame('not_started', $first['steps'][0]['completion_status']);
        self::assertSame('unresolved', $first['steps'][0]['resource_mapping_status']);
        self::assertNotSame($first['draft_id'], $second['draft_id']);
        self::assertNotSame($first['steps'][0]['draft_step_id'], $second['steps'][0]['draft_step_id']);
        self::assertSame($first['definition_digest'], $second['definition_digest']);
        foreach (['owned_resources_verified', 'persisted', 'approved', 'action_authority'] as $flag) {
            self::assertFalse($first[$flag]);
        }
        self::assertSame($json, $service->exportPortable(StrategyPortableDefinition::parse($json)));
    }

    public function test_unknown_state_authority_duplicate_keys_and_invalid_resource_aliases_reject(): void
    {
        $valid = $this->json([$this->step()]);
        foreach ([
            $this->json([$this->step()], 2),
            str_replace('"schema_version":1', '"schema_version":1,"schema_version":1', $valid),
            $this->json([$this->step(['completed' => true])]),
            $this->json([$this->step(['permission' => 'execute'])]),
            $this->json([$this->step(['type' => 'EXECUTE'])]),
            $this->json([$this->step(['amount_source' => 'INCOME_SOURCE'])]),
            $this->json([$this->step(['from_alias' => null])]),
            $this->json([$this->step(['to_alias' => 'source_a'])]),
            $this->json([$this->step(['from_alias' => 'account:foreign'])]),
            $this->json([$this->step(['custom_amount_minor' => 42])]),
            $this->json([$this->step(['custom_amount_minor' => '1+2'])]),
            $this->json([$this->step(), $this->step()]),
        ] as $invalid) {
            try {
                (new StrategyDefinitionImportExportService())->importPreview($invalid);
                self::fail('Invalid portable input accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('portable', strtolower($exception->getMessage()));
            }
        }
    }

    public function test_canonical_bounds_empty_and_maximum_steps(): void
    {
        $service = new StrategyDefinitionImportExportService();
        self::assertSame([], $service->importPreview($this->json([]))['steps']);
        $steps = [];
        for ($i = 0; $i < 128; $i++) {
            $steps[] = $this->step(['step_key' => 'synthetic_'.$i]);
        }
        self::assertCount(128, $service->importPreview($this->json($steps))['steps']);
        $steps[] = $this->step(['step_key' => 'synthetic_overflow']);
        foreach ([$this->json($steps), str_repeat(' ', 65537), ' '.$this->json([]),
            str_repeat('[', 12).str_repeat(']', 12), '{"schema_version":1,"steps":{}}', '{"schema_version":1,"steps":[1e400]}'] as $invalid) {
            try {
                $service->importPreview($invalid);
                self::fail('Invalid envelope accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('portable', strtolower($exception->getMessage()));
            }
        }
    }
}
