import React from "react";
import DashboardGrid from "../components/modules/dashboard/DashboardGrid";

// Feature Widgets
import AssetsWidget from "../features/assets/presentation/components/AssetsWidget";
import StrategyWidget from "../features/strategy/presentation/components/StrategyWidget";
import FundsWidget from "../features/funds/presentation/components/FundsWidget";
import GarageWidget from "../features/garage/presentation/components/GarageWidget";
import BudgetWidget from "../features/budget/presentation/components/BudgetWidget";

const Dashboard = () => {
  return (
    <div className="pb-12 animate-in fade-in duration-500">
      <DashboardGrid>
        {/* Header / Assets */}
        <div key="assets">
          <AssetsWidget />
        </div>

        {/* Strategy */}
        <div key="strategy">
          <StrategyWidget />
        </div>

        {/* Funds */}
        <div key="funds">
          <FundsWidget />
        </div>

        {/* Budget */}
        <div key="budget">
          <BudgetWidget />
        </div>

        {/* Garage */}
        <div key="garage">
          <GarageWidget />
        </div>

        {/* Placeholder */}
        <div key="placeholder">
          <div className="h-full border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-2xl flex items-center justify-center">
            <p className="text-slate-400 text-sm font-medium">
              ✨ Altri widget in arrivo...
            </p>
          </div>
        </div>
      </DashboardGrid>
    </div>
  );
};

export default Dashboard;
