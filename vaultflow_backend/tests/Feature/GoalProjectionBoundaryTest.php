<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FinancialGoal;
use App\Models\GoalScenario;
use App\Models\User;
use App\Services\GoalProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class GoalProjectionBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(array $flows = [], string $starting = '100.00', string $target = '100.00',
        string $income = '10.00', string $expenses = '0.00'): array
    {
        $owner = User::factory()->create();
        $goal = FinancialGoal::create(['user_id' => $owner->id, 'name' => 'Synthetic threshold',
            'starting_balance' => $starting, 'target_amount' => $target]);
        $scenario = GoalScenario::create(['financial_goal_id' => $goal->id, 'name' => 'Synthetic nominal flow',
            'monthly_income' => $income, 'monthly_fixed_expenses' => $expenses, 'one_time_costs' => $flows]);

        return [$owner, $goal, $scenario];
    }

    public function test_target_equality_is_evaluated_after_signed_month_zero_flows(): void
    {
        [, $goal, $scenario] = $this->fixture([['month_offset'=>0,'amount'=>'-10.00'],['month_offset'=>2,'amount'=>'-20.00']]);
        $service = new GoalProjectionService();
        $up = $service->projectScenario($goal,$scenario,3,'at_least');
        self::assertSame(['9000','10000','9000','10000'],array_column($up['months'],'balance_minor'));
        self::assertSame(1,$up['target_crossing_month']);
        self::assertTrue($up['reaches_target']);
        self::assertSame(0,$service->projectScenario($goal,$scenario,3,'at_most')['target_crossing_month']);
        $unknown = $service->projectScenario($goal,$scenario,3);
        self::assertNull($unknown['reaches_target']);
        self::assertNull($unknown['target_crossing_month']);
        self::assertSame('direction_required',$unknown['target_status']);

        [, $other, $credit] = $this->fixture([['month_offset'=>0,'amount'=>'10.00']],income:'0',expenses:'1');
        self::assertSame(0,$service->projectScenario($other,$credit,1,'at_least')['target_crossing_month']);
        $down = $service->projectScenario($other,$credit,1,'at_most');
        self::assertFalse($down['reaches_target']);
        self::assertNull($down['target_crossing_month']);
    }

    public function test_cent_arithmetic_zero_and_unknown_are_distinct(): void
    {
        [, $goal, $scenario] = $this->fixture([['month_offset'=>0,'amount'=>'0.01']], '0.00','0.03','0.02','0.00');
        $service = new GoalProjectionService();
        $result = $service->projectGoal($goal,1,'at_least');
        self::assertSame('0',$result['goal']['starting_balance_minor']);
        self::assertSame(['1','3'],array_column($result['scenarios'][0]['months'],'balance_minor'));
        self::assertSame(1,$result['scenarios'][0]['target_crossing_month']);
        // Exact equality at zero after all flows.
        [, $zero, $zeroScenario] = $this->fixture([], '0.00','0.00','0.00','0.00');
        foreach (['at_least','at_most'] as $direction) {
            self::assertSame(0,$service->projectScenario($zero,$zeroScenario,1,$direction)['target_crossing_month']);
        }
        $goal->starting_balance = null;
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1,'at_least'),'amount');
    }

    public function test_http_horizon_and_direction_fail_closed_before_computation(): void
    {
        [$owner,$goal] = $this->fixture();
        Sanctum::actingAs($owner,['*']);
        $url = '/api/v1/goals/'.$goal->id.'/projection';
        foreach (['0','-1','601','9999999999999999999999999','2.5','2e2','abc',''] as $value) {
            $this->getJson($url.'?months='.urlencode($value))->assertUnprocessable();
        }
        $this->getJson($url.'?months[]=12')->assertUnprocessable();
        $this->getJson($url.'?target_direction=sideways')->assertUnprocessable();
        $this->getJson($url.'?target_direction[]=at_least')->assertUnprocessable();
        $this->getJson($url.'?months=600&target_direction=at_least')->assertOk();
        $this->getJson($url)->assertOk();
        Sanctum::actingAs(User::factory()->create(),['*']);
        $this->getJson($url.'?months=999999999')->assertForbidden();
    }

    public function test_service_bounds_and_persisted_payload_rejection(): void
    {
        [, $goal, $scenario] = $this->fixture();
        $service = new GoalProjectionService();
        foreach ([0,-1,601,PHP_INT_MAX] as $horizon) {
            $this->reject(fn () => $service->projectGoal($goal,$horizon),'months');
            $this->reject(fn () => $service->projectScenario($goal,$scenario,$horizon),'months');
        }
        self::assertCount(601,$service->projectScenario($goal,$scenario,600,'at_least')['months']);
        $scenario->one_time_costs = array_fill(0,129,['month_offset'=>0,'amount'=>'0.01']);
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'one_time_costs');
        $scenario->one_time_costs = [['month_offset'=>601,'amount'=>'1']];
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'one_time_costs');
        $scenario->one_time_costs = [['month_offset'=>0,'amount'=>'0.001']];
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'amount');
        $scenario->one_time_costs = [['month_offset'=>0]];
        $this->reject(fn () => $service->projectScenario($goal,$scenario,1),'one_time_costs');
        // Raw persisted oversized JSON is rejected by the bounded query, not silently omitted.
        DB::table('goal_scenarios')->where('id',$scenario->id)->update([
            'one_time_costs'=>json_encode([['month_offset'=>0,'amount'=>'1','label'=>str_repeat('x',65537)]],JSON_THROW_ON_ERROR),
        ]);
        $this->reject(fn () => $service->projectGoal($goal,1),'one_time_costs');
        DB::table('goal_scenarios')->where('id',$scenario->id)->update(['one_time_costs'=>'[]']);
        for ($i=1;$i<=16;$i++) {
            GoalScenario::create(['financial_goal_id'=>$goal->id,'name'=>'Synthetic scenario '.$i,
                'monthly_income'=>'0','monthly_fixed_expenses'=>'0','one_time_costs'=>[]]);
        }
        $this->reject(fn () => $service->projectGoal($goal,1),'scenarios');
        [, $other] = $this->fixture();
        $this->reject(fn () => $service->projectScenario($other,$scenario,1),'scenarios');
    }

    private function reject(callable $operation,string $key): void
    {
        try {
            $operation();
            self::fail('Invalid projection input accepted.');
        } catch (ValidationException $error) {
            self::assertArrayHasKey($key,$error->errors());
        }
    }
}
