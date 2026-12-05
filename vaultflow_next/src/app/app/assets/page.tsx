import type { Metadata } from "next";
import AssetsPage from "@/features/assets/presentation/pages/AssetsPage";

export const metadata: Metadata = { title: "Assets" };

export default function Page() {
  return <AssetsPage />;
}
