import type { Metadata } from "next";
import RegisterPage from "@/features/auth/presentation/pages/RegisterPage";

export const metadata: Metadata = { title: "Register" };

export default function Page() {
  return <RegisterPage />;
}
