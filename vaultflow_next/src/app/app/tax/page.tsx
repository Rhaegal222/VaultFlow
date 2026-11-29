import type { Metadata } from "next";
import TaxPage from "@/features/tax/presentation/pages/TaxPage";

export const metadata: Metadata = { title: "Tax" };

export default function Page() {
  return <TaxPage />;
}
