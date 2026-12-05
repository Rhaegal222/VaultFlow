import type { Metadata } from "next";
import TermsPage from "@/features/landing/presentation/pages/TermsPage";

export const metadata: Metadata = { title: "Terms" };

export default function Page() {
  return <TermsPage />;
}
