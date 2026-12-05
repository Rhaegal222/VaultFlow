import type { Metadata } from "next";
import ForgotPasswordPage from "@/features/auth/presentation/pages/ForgotPasswordPage";

export const metadata: Metadata = { title: "Password" };

export default function Page() {
  return <ForgotPasswordPage />;
}
