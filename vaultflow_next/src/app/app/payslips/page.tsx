import type { Metadata } from "next";
import PayslipsPage from "@/features/payslips/presentation/pages/PayslipsPage";

export const metadata: Metadata = { title: "Payslips" };

export default function Page() {
  return <PayslipsPage />;
}
