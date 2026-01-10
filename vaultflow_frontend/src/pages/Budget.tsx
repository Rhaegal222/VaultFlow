import React from "react";
import FixedCostsCard from "../features/budget/presentation/components/FixedCostsCard";
import VariableCostsCard from "../features/budget/presentation/components/VariableCostsCard";
import BudgetDashboard from "../features/budget/presentation/components/BudgetDashboard";
import { useBudget } from "../features/budget/application/useBudget";

const Budget = () => {
  return <BudgetDashboard />;
};

export default Budget;
