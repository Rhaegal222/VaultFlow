import type { Config } from "tailwindcss";

/**
 * Same theme as the CDN config in vaultflow_frontend/index.html
 * (Tailwind v3.4, the version served by cdn.tailwindcss.com).
 */
const config: Config = {
  darkMode: "class",
  content: ["./src/**/*.{ts,tsx}"],
  theme: {
    extend: {
      colors: {
        slate: {
          850: "#1e293b", // Custom dark shade
          900: "#0f172a", // Vault Slate
          950: "#020617",
        },
        emerald: {
          450: "#10b981", // Emerald Flow
          500: "#10b981",
        },
      },
      fontFamily: {
        sans: ["var(--font-inter)", "Inter", "system-ui", "sans-serif"],
      },
    },
  },
  plugins: [],
};

export default config;
