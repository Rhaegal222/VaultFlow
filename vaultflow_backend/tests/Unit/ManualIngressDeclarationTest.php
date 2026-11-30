<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Accounting\ManualIngressDeclaration;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ManualIngressDeclarationTest extends TestCase
{
    private function fields(): array
    {
        return ['version' => 1, 'operation_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'kind' => 'deposit', 'asset_id' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            'amount_minor' => '37', 'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2024-09-01',
            'counter_asset_id' => null, 'expected_current_minor' => null, 'confirmed' => true];
    }

    public function test_declaration_reuses_existing_exact_command_semantics_and_stable_digest(): void
    {
        $fields = $this->fields();
        $value = ManualIngressDeclaration::fromFields($fields);
        $manual = new ManualLedgerCommand($fields['operation_id'], LedgerOperation::Deposit, $fields['asset_id'],
            new MinorAmount(37, 'EUR', 2), '2024-09-01');
        $digest = hash('sha256', json_encode([1, 'manual_ingress_declaration', $fields['operation_id'],
            $manual->digest(), true], JSON_THROW_ON_ERROR));
        self::assertSame($digest, $value->declarationDigest);
        self::assertSame($digest, ManualIngressDeclaration::fromFields(array_reverse($fields, true))->declarationDigest);
        self::assertNotSame($digest, ManualIngressDeclaration::fromFields(array_replace($fields, ['amount_minor' => '38']))->declarationDigest);
        self::assertNotSame($digest, ManualIngressDeclaration::fromFields(array_replace($fields,
            ['operation_id' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc']))->declarationDigest);
        self::assertSame(37, $value->amount->minor);
        self::assertSame(PHP_INT_MAX, ManualIngressDeclaration::fromFields(array_replace($fields,
            ['amount_minor' => (string) PHP_INT_MAX]))->amount->minor);
        foreach (['opening', 'set', 'withdrawal', 'transfer'] as $kind) {
            $input = array_replace($fields, ['kind' => $kind]);
            if ($kind === 'set') {
                $input['amount_minor'] = '-9';
                $input['expected_current_minor'] = '0';
            }
            if ($kind === 'transfer') {
                $input['counter_asset_id'] = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
            }
            self::assertSame($kind, ManualIngressDeclaration::fromFields($input)->kind->value);
        }
    }

    public function test_rejects_lossy_money_implicit_confirmation_and_client_authority_fields(): void
    {
        $fields = $this->fields();
        foreach ([37, 37.0, '037', '-0', '3.7', '3e1', ' 37', '', '+37', true,
            (string) PHP_INT_MIN, (string) PHP_INT_MAX.'0'] as $value) {
            $this->reject(array_replace($fields, ['amount_minor' => $value]));
        }
        foreach ([['confirmed' => 1], ['confirmed' => 'true'], ['confirmed' => false],
            ['version' => '1'], ['scale' => '2'], ['scale' => 19], ['currency' => 'eur'],
            ['operation_id' => strtoupper($fields['operation_id'])], ['owner_id' => 1],
            ['operation_key' => 'arbitrary'], ['provenance' => 'p2_reconciled'],
            ['booked_on' => '2024-02-30'], ['kind' => 'reversal'], ['kind' => 'set'],
            ['expected_current_minor' => '0'], ['amount_minor' => '0'],
            ['kind' => 'transfer'], ['kind' => 'transfer', 'counter_asset_id' => $fields['asset_id']]] as $change) {
            $this->reject(array_replace($fields, $change));
        }
        unset($fields['confirmed']);
        $this->reject($fields);
    }

    private function reject(array $fields): void
    {
        try {
            ManualIngressDeclaration::fromFields($fields);
            self::fail('Invalid manual declaration accepted.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }
    }
}
