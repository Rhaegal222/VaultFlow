import type { Metadata } from "next";
import FaqPage from "@/features/landing/presentation/pages/FaqPage";

export const metadata: Metadata = { title: "FAQ" };

export default function Page() {
  return <FaqPage />;
}
