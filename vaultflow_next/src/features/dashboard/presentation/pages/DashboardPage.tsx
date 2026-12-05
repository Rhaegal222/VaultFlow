"use client";

import React, { useState, useCallback } from "react";
import DashboardGrid from "@/components/modules/dashboard/DashboardGrid";

// Feature Widgets
import AssetsWidget from "@/features/assets/presentation/components/AssetsWidget";
import StrategyWidget from "@/features/strategy/presentation/components/StrategyWidget";
import FundsWidget from "@/features/funds/presentation/components/FundsWidget";
import GarageWidget from "@/features/garage/presentation/components/GarageWidget";
import BudgetWidget from "@/features/budget/presentation/components/BudgetWidget";
import DebtWidget from "@/features/debt/presentation/components/DebtWidget";
import AnalyticsWidget from "@/features/analytics/presentation/components/AnalyticsWidget";

// SmartCapture AI Input
import { SmartCaptureInput } from "@/features/smart-capture";

// Real-time Updates
import { useRealtimeUpdates } from "@/core/realtime";

const Dashboard = () => {
  // Refresh key to trigger widget re-renders
  const [refreshKey, setRefreshKey] = useState(0);

  const handleSmartCaptureSuccess = useCallback((transactionId: string) => {
    console.log("SmartCapture created transaction:", transactionId);
    // Trigger widget refresh
    setRefreshKey(prev => prev + 1);
  }, []);

  // Real-time updates via Reverb WebSockets
  useRealtimeUpdates({
    userId: 1, // TODO: Get from auth context
    onTransactionCreated: (transaction) => {
      console.log("Real-time: New transaction received", transaction);
      setRefreshKey(prev => prev + 1);
    },
  });

  return (
    <div className="pb-12 animate-in fade-in duration-500">
      {/* SmartCapture AI Input - Premium Feature */}
      <div className="mb-8">
        <SmartCaptureInput
          onSuccess={handleSmartCaptureSuccess}
          className="max-w-2xl mx-auto"
        />
      </div>

      <DashboardGrid key={refreshKey}>
        <AnalyticsWidget key="analytics" />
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
