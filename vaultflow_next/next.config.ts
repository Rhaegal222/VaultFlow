import type { NextConfig } from "next";

/**
 * VaultFlow Next.js configuration.
 *
 * - `output: "standalone"` produces a self-contained server in `.next/standalone`
 *   used by the production Dockerfile.
 * - Path aliases (`@/`, `@components/`, `@context/`, ...) are resolved from
 *   tsconfig.json `paths`, mirroring vaultflow_frontend/vite.config.ts.
 * - No secret is exposed to the client bundle: only `NEXT_PUBLIC_*` variables
 *   are inlined. GEMINI_API_KEY (injected client-side by the Vite config) is
 *   intentionally NOT forwarded here.
 */
const nextConfig: NextConfig = {
  output: "standalone",
  reactStrictMode: true,
  poweredByHeader: false,
  allowedDevOrigins: process.env.NEXT_ALLOWED_DEV_ORIGIN
    ? [process.env.NEXT_ALLOWED_DEV_ORIGIN]
    : undefined,
};

export default nextConfig;
