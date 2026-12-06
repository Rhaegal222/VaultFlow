// API Base Configuration
// NEXT_PUBLIC_API_URL replaces VITE_API_URL (inlined at build time, public value).
export const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://localhost/api/v1/web";
