import type { Metadata } from "next";
import AboutPage from "@/features/landing/presentation/pages/AboutPage";

export const metadata: Metadata = { title: "About" };

export default function Page() {
  return <AboutPage />;
}
