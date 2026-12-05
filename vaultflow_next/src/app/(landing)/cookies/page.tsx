import type { Metadata } from "next";
import CookiePolicyPage from "@/features/landing/presentation/pages/CookiePolicyPage";

export const metadata: Metadata = { title: "Cookies" };

export default function Page() {
  return <CookiePolicyPage />;
}
