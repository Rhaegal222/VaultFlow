import type { Metadata } from "next";
import FundsPage from "@/features/funds/presentation/pages/FundsPage";

export const metadata: Metadata = { title: "Funds" };

export default function Page() {
  return <FundsPage />;
}
