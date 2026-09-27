import React, { Suspense, useEffect } from "react";
import { HashRouter, useRoutes, Navigate } from "react-router-dom";
import Layout from "@components/Layout";
import { Loader2 } from "lucide-react";
import { syncReferenceData } from "./services/referenceDataService";

// Feature Routes
import { landingRoutes, LandingLayout, LandingGatePage } from "./features/landing";
import { authRoutes } from "./features/auth";
import { dashboardRoutes } from "./features/dashboard";
import { garageRoutes } from "./features/garage";
import { assetsRoutes } from "./features/assets";
import { fundsRoutes } from "./features/funds";
import { strategyRoutes } from "./features/strategy";
import { budgetRoutes } from "./features/budget";
import { analyticsRoutes } from "./features/analytics";
import { debtRoutes } from "./features/debt";
import { taxRoutes } from "./features/tax";
import { incomeRoutes } from "./features/income";
import { transactionsRoutes } from "./features/transactions";
import { payslipsRoutes } from "./features/payslips";

// Contexts
import { FinanceProvider, useFinance } from "@context/FinanceContext";
import { PrivacyProvider } from "./context/PrivacyContext";
import { SyncProvider } from "./context/SyncContext";

// Components
const SessionGuard = ({ children }: { children: React.ReactNode }) => {
  const { sessionActive } = useFinance();
  if (!sessionActive) {
    return <LandingGatePage />;
  }
  return children;
};

const LoadingFallback = () => (
  <div className="h-screen w-full flex items-center justify-center bg-slate-50 dark:bg-slate-950">
    <Loader2 className="w-8 h-8 animate-spin text-emerald-500" />
  </div>
);

const AppRoutes = () => {
  const element = useRoutes([
    // Public (Landing)
    {
      element: <LandingLayout />,
      children: landingRoutes
    },
    // Auth
    ...authRoutes,
    // Protected (App)
    {
      path: "/app",
      element: (
        <SessionGuard>
          <Layout />
        </SessionGuard>
      ),
      children: [
        ...dashboardRoutes,
        ...garageRoutes,
        ...assetsRoutes,
        ...fundsRoutes,
        ...strategyRoutes,
        ...budgetRoutes,
        ...debtRoutes,
        ...analyticsRoutes,
        ...taxRoutes,
        ...incomeRoutes,
        ...transactionsRoutes,
        ...payslipsRoutes
      ]
    },
    // 404
    {
      path: "*",
      element: <Navigate to="/not-found" replace />
    }
  ]);

  return element;
};

function App() {
  useEffect(() => {
    // Best-effort, offline-first refresh of bundled reference data
    // (bank CSV import profiles, tax brackets) from the backend.
    syncReferenceData();
  }, []);

  return (
    <PrivacyProvider>
      <FinanceProvider>
        <SyncProvider>
          <HashRouter>
            <Suspense fallback={<LoadingFallback />}>
              <AppRoutes />
            </Suspense>
          </HashRouter>
        </SyncProvider>
      </FinanceProvider>
    </PrivacyProvider>
  );
}

export default App;
