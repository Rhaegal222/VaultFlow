import type { Metadata } from "next";
import AIFeaturesPage from "@/features/landing/presentation/pages/AIFeaturesPage";

export const metadata: Metadata = { title: "Features" };

export default function Page() {
  return <AIFeaturesPage />;
}
