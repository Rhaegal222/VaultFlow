import type { Metadata } from "next";
import DebtPage from "@/features/debt/presentation/pages/DebtPage";

export const metadata: Metadata = { title: "Debt" };

export default function Page() {
  return <DebtPage />;
}
