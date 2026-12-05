import type { Metadata } from "next";
import PrivacyPage from "@/features/landing/presentation/pages/PrivacyPage";

export const metadata: Metadata = { title: "Privacy" };

export default function Page() {
  return <PrivacyPage />;
}
