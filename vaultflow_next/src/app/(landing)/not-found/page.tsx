import type { Metadata } from "next";
import NotFoundPage from "@/features/landing/presentation/pages/NotFoundPage";

export const metadata: Metadata = { title: "404" };

export default function Page() {
  return <NotFoundPage />;
}
