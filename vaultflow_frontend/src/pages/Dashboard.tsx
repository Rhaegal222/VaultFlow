import React from "react";
import DashboardGrid from "../components/modules/dashboard/DashboardGrid";

// Feature Widgets
import AssetsWidget from "../features/assets/presentation/components/AssetsWidget";
import StrategyWidget from "../features/strategy/presentation/components/StrategyWidget";
import FundsWidget from "../features/funds/presentation/components/FundsWidget";
import GarageWidget from "../features/garage/presentation/components/GarageWidget";
import BudgetWidget from "../features/budget/presentation/components/BudgetWidget";
import DebtWidget from "../features/debt/presentation/components/DebtWidget";

const Dashboard = () => {
  return (
    <div className="pb-12 animate-in fade-in duration-500">
      <DashboardGrid>
        <AssetsWidget key="assets" />
        <StrategyWidget key="strategy" />
        <FundsWidget key="funds" />
        <BudgetWidget key="budget" />
        <GarageWidget key="garage" />
        <DebtWidget key="debt" />
      </DashboardGrid>
    </div>
  );
};

export default Dashboard;
