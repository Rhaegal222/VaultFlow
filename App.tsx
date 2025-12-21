import React from "react";
import { HashRouter, Routes, Route, Navigate } from "react-router-dom";
import Layout from "./components/Layout";
import Dashboard from "./pages/Dashboard";
import Garage from "./pages/Garage";
import Assets from "./pages/Assets";
import Funds from "./pages/Funds";
import Strategy from "./pages/Strategy";
import Budget from "./pages/Budget";
import LandingGate from "./pages/LandingGate";
import { FinanceProvider, useFinance } from "./context/FinanceContext";

const SessionGuard = ({ children }: { children: React.ReactNode }) => {
  const { sessionActive } = useFinance();
  if (!sessionActive) {
    return <LandingGate />;
  }
  return children;
};

function App() {
  return (
    <FinanceProvider>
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
            <Route path="assets" element={<Assets />} />
            <Route path="funds" element={<Funds />} />
            <Route path="budget" element={<Budget />} />
            <Route path="garage" element={<Garage />} />
            <Route path="strategy" element={<Strategy />} />
            <Route path="*" element={<Navigate to="/" replace />} />
          </Route>
        </Routes>
      </HashRouter>
    </FinanceProvider>
  );
}

export default App;
