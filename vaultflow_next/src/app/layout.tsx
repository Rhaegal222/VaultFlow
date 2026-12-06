import type { Metadata, Viewport } from "next";
import localFont from "next/font/local";
import "./globals.css";
import Providers from "./providers";
import { getRequestLanguage } from "@/core/i18n/server";

// Inter (variable, weights 100-900) self-hosted: the Vite app loaded it from
// fonts.googleapis.com; here no third-party request is made (privacy-first).
const inter = localFont({
  src: [
    { path: "./fonts/inter-latin-wght-normal.woff2", weight: "100 900", style: "normal" },
    { path: "./fonts/inter-latin-ext-wght-normal.woff2", weight: "100 900", style: "normal" },
  ],
  variable: "--font-inter",
  display: "swap",
});

export const metadata: Metadata = {
  title: {
    default: "VaultFlow | Asset Management",
    template: "%s | VaultFlow",
  },
  description:
    "VaultFlow - personal finance vault: encrypted .vaultflow file, offline-first.",
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
};

/**
 * Applies the stored theme (or the system preference) before first paint,
 * like ThemeToggle did on mount in the Vite app, avoiding a light/dark flash.
 * Runs in the browser only; no storage access happens during server render.
 */
const themeInitScript = `(function(){try{var s=localStorage.getItem("theme");var d=s==="dark"||(s!=="light"&&window.matchMedia("(prefers-color-scheme: dark)").matches);document.documentElement.classList.toggle("dark",d);}catch(e){}})();`;

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const lang = await getRequestLanguage();
  return (
    <html lang={lang} className={`dark ${inter.variable}`} suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: themeInitScript }} />
      </head>
      <body className="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased selection:bg-emerald-500 selection:text-white transition-colors duration-300">
        <Providers lang={lang}>{children}</Providers>
      </body>
    </html>
  );
}
