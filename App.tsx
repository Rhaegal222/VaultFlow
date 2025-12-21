import React from 'react';
import { HashRouter, Routes, Route, Navigate } from 'react-router-dom';
import Layout from './components/Layout';
import Dashboard from './pages/Dashboard';
import Auctions from './pages/Auctions';
import Garage from './pages/Garage';
import CashFlow from './pages/CashFlow';
import LandingGate from './pages/LandingGate';
import { FinanceProvider, useFinance } from './context/FinanceContext';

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
          <Route path="/" element={
            <SessionGuard>
              <Layout />
            </SessionGuard>
          }>
            <Route index element={<Dashboard />} />
            <Route path="auctions" element={<Auctions />} />
            <Route path="garage" element={<Garage />} />
            <Route path="cashflow" element={<CashFlow />} />
            <Route path="*" element={<Navigate to="/" replace />} />
          </Route>
        </Routes>
      </HashRouter>
    </FinanceProvider>
  );
}

export default App;