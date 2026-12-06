import type { Metadata } from "next";
import TransactionsPage from "@/features/transactions/presentation/pages/Transactions";

export const metadata: Metadata = { title: "Transactions" };

export default function Page() {
  return <TransactionsPage />;
}
