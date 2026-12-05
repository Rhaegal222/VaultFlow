import LandingLayout from "@/features/landing/presentation/layouts/LandingLayout";
import NotFoundPage from "@/features/landing/presentation/pages/NotFoundPage";

/** Catch-all 404 (was `path: "*" -> <Navigate to="/not-found"/>`), now served with HTTP 404. */
export default function NotFound() {
  return (
    <LandingLayout>
      <NotFoundPage />
    </LandingLayout>
  );
}
