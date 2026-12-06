import type { Metadata } from "next";
import ContactPage from "@/features/landing/presentation/pages/ContactPage";

export const metadata: Metadata = { title: "Contact" };

export default function Page() {
  return <ContactPage />;
}
