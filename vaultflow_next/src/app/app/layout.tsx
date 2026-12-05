import AppShell from "./AppShell";

/** Protected area: /app/* (was <SessionGuard><Layout/></SessionGuard> in App.tsx). */
export default function Layout({ children }: { children: React.ReactNode }) {
  return <AppShell>{children}</AppShell>;
}
