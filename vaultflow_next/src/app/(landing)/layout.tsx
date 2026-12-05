import LandingLayout from "@/features/landing/presentation/layouts/LandingLayout";

/** Public marketing pages share the landing header/footer (was <LandingLayout><Outlet/>). */
export default function Layout({ children }: { children: React.ReactNode }) {
  return <LandingLayout>{children}</LandingLayout>;
}
