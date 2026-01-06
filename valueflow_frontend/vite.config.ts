import path from "path";
import { defineConfig, loadEnv } from "vite";
import react from "@vitejs/plugin-react";

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, ".", "");
  return {
    server: {
      port: 3000,
      host: "0.0.0.0",
      allowedHosts: [env.VITE_ALLOWED_HOST],
    },
    plugins: [react()],
    define: {
      "process.env.API_KEY": JSON.stringify(env.GEMINI_API_KEY),
      "process.env.GEMINI_API_KEY": JSON.stringify(env.GEMINI_API_KEY),
    },
    resolve: {
      alias: {
        "@": "/src",
        "@components": "/src/components",
        "@context": "/src/context",
        "@hooks": "/src/hooks",
        "@services": "/src/services",
        "@pages": "/src/pages",
        "@types": "/src/types",
        "@constants": "/src/constants",
      },
    },
  };
});
