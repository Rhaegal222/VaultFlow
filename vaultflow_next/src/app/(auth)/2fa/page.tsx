import type { Metadata } from "next";
import TwoFactorPage from "@/features/auth/presentation/pages/TwoFactorPage";

export const metadata: Metadata = { title: "2FA" };

export default function Page() {
  return <TwoFactorPage />;
}
