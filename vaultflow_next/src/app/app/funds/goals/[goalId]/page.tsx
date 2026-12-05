import type { Metadata } from "next";
import GoalDetailPage from "@/features/funds/presentation/pages/GoalDetailPage";

export const metadata: Metadata = { title: "Goal" };

export default function Page() {
  return <GoalDetailPage />;
}
