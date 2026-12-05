// Core i18n module
// Clean Architecture: Internationalization layer
//
// Next.js port notes:
// - The language is resolved on the server (cookie `i18next` or the
//   Accept-Language header, see src/core/i18n/server.ts) and written to
//   <html lang>. The browser instance starts from that value so the first
//   client render matches the server HTML (no hydration mismatch).
// - On the client the LanguageDetector is still registered so that
//   `changeLanguage()` caches the choice in localStorage AND in the
//   `i18next` cookie, which the server reads on the next request.
// - On the server no browser API is touched: each request renders with a
//   cloned instance (see I18nProvider).

import i18n from "i18next";
import { initReactI18next } from "react-i18next";
import LanguageDetector from "i18next-browser-languagedetector";
import { resources } from "./translations";
import { DEFAULT_LANGUAGE, normalizeLanguage } from "./languages";

const isBrowser = typeof window !== "undefined";

if (!i18n.isInitialized) {
  if (isBrowser) i18n.use(LanguageDetector);
  i18n.use(initReactI18next).init({
    resources,
    lng: isBrowser
      ? normalizeLanguage(document.documentElement.lang)
      : DEFAULT_LANGUAGE,
    fallbackLng: "it",
    initImmediate: false,
    detection: {
      order: ["cookie", "localStorage", "navigator", "htmlTag"],
      lookupCookie: "i18next",
      caches: ["localStorage", "cookie"],
      cookieMinutes: 60 * 24 * 365,
      cookieOptions: { path: "/", sameSite: "lax" },
    },
    interpolation: {
      escapeValue: false,
    },
  });
}

export default i18n;
