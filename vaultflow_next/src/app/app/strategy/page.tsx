import type { Metadata } from "next";
import StrategyPage from "@/features/strategy/presentation/pages/StrategyPage";

export const metadata: Metadata = { title: "Strategy" };

export default function Page() {
  return <StrategyPage />;
}
