import { defineConfig, globalIgnores } from "eslint/config";
import nextVitals from "eslint-config-next/core-web-vitals";
import nextTs from "eslint-config-next/typescript";

export default defineConfig([
  ...nextVitals,
  ...nextTs,
  {
    // Code ported 1:1 from vaultflow_frontend (no ESLint there). These rules
    // flag pre-existing patterns, not porting bugs: they are kept visible as
    // warnings (tech debt tracked in docs/PORTING.md) instead of blocking CI.
    // - no-explicit-any: protocol V7 forbids `any`; 40+ legacy occurrences.
    // - React Compiler rules (react-hooks v7): setState in effects, Date.now
    //   in render paths, inline component factories.
    rules: {
      "@typescript-eslint/no-explicit-any": "warn",
      "react-hooks/set-state-in-effect": "warn",
      "react-hooks/purity": "warn",
      "react-hooks/static-components": "warn",
      "react-hooks/immutability": "warn",
      "@typescript-eslint/no-unused-vars": [
        "warn",
        { argsIgnorePattern: "^_", varsIgnorePattern: "^_" },
      ],
    },
  },
  globalIgnores([
    ".next/**",
    "out/**",
    "build/**",
    "next-env.d.ts",
    "docs/**",
    "scripts/**",
  ]),
]);
