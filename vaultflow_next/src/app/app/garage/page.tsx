import type { Metadata } from "next";
import GaragePage from "@/features/garage/presentation/pages/GaragePage";

export const metadata: Metadata = { title: "Garage" };

export default function Page() {
  return <GaragePage />;
}
