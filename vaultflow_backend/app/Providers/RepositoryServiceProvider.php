<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Asset\AssetInterface;
use App\Contracts\Goal\FinancialGoalInterface;
use App\Contracts\Goal\GoalScenarioInterface;
use App\Contracts\Insight\InsightInterface;
use App\Contracts\Payslip\PayslipInterface;
use App\Contracts\ReferenceData\ReferenceDataInterface;
use App\Contracts\Transaction\TransactionInterface;
use App\Repositories\AssetRepository;
use App\Repositories\FinancialGoalRepository;
use App\Repositories\GoalScenarioRepository;
use App\Repositories\Insight\InsightRepository;
use App\Repositories\PayslipRepository;
use App\Repositories\ReferenceData\ReferenceDataRepository;
use App\Repositories\TransactionRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Central binding point for Repository -> Contract interfaces (STD-008 §4.5).
 * Each new module's Repository/Interface pair is registered here rather than
 * in the module's own provider, so concurrent work on different modules
 * never needs to touch the same file.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        AssetInterface::class => AssetRepository::class,
        FinancialGoalInterface::class => FinancialGoalRepository::class,
        GoalScenarioInterface::class => GoalScenarioRepository::class,
        InsightInterface::class => InsightRepository::class,
        PayslipInterface::class => PayslipRepository::class,
        ReferenceDataInterface::class => ReferenceDataRepository::class,
        TransactionInterface::class => TransactionRepository::class,
    ];
}
