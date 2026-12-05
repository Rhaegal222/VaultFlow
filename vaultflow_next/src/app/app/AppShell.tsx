"use client";

import Layout from "@components/Layout";
import { useFinance } from "@context/FinanceContext";
import LandingGatePage from "@/features/landing/presentation/pages/LandingGatePage";

/**
 * Session guard: without an active (guest or loaded) session the gate page is
 * shown instead of the app. The vault lives only in client memory, so on the
 * server this always renders the gate (sessionActive === false).
 */
export default function AppShell({ children }: { children: React.ReactNode }) {
  const { sessionActive } = useFinance();
  if (!sessionActive) {
    return <LandingGatePage />;
  }
  return <Layout>{children}</Layout>;
}
