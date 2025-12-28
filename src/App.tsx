import React from "react";
import { HashRouter, Routes, Route, Navigate } from "react-router-dom";
import Layout from "@components/Layout";
import Dashboard from "@pages/Dashboard";
import Garage from "@pages/Garage";
import Assets from "@pages/Assets";
import Funds from "@pages/Funds";
import Strategy from "@pages/Strategy";
import Budget from "@pages/Budget";
import DebtPage from "./features/debt/presentation/pages/DebtPage";
import AnalyticsPage from "./features/analytics/presentation/pages/AnalyticsPage";
import TaxPage from "./features/tax/presentation/pages/TaxPage";

import IncomePage from "./features/income/presentation/pages/Income";
import TransactionsPage from "./features/transactions/presentation/pages/Transactions";
import LandingGate from "@pages/LandingGate";
import { FinanceProvider, useFinance } from "@context/FinanceContext";
import { PrivacyProvider } from "./context/PrivacyContext";
import { SyncProvider } from "./context/SyncContext";

const SessionGuard = ({ children }: { children: React.ReactNode }) => {
  const { sessionActive } = useFinance();
  if (!sessionActive) {
    return <LandingGate />;
  }
  return children;
};

function App() {
  return (
    <PrivacyProvider>
      <FinanceProvider>
        <SyncProvider>
          <HashRouter>
            <Routes>
              <Route
                path="/"
                element={
                  <SessionGuard>
                    <Layout />
                  </SessionGuard>
                }
              >
                <Route index element={<Dashboard />} />
                <Route path="garage" element={<Garage />} />
                <Route path="assets" element={<Assets />} />
                <Route path="funds" element={<Funds />} />
                <Route path="strategy" element={<Strategy />} />
                <Route path="budget" element={<Budget />} />
                <Route path="debt" element={<DebtPage />} />
                <Route path="analytics" element={<AnalyticsPage />} />
                <Route path="tax" element={<TaxPage />} />
                <Route path="income" element={<IncomePage />} />
                <Route path="transactions" element={<TransactionsPage />} />
                <Route path="*" element={<Navigate to="/" replace />} />
              </Route>
            </Routes>
          </HashRouter>
        </SyncProvider>
      </FinanceProvider>
    </PrivacyProvider>
  );
}

export default App;
