"use client";

import React, { useMemo } from "react";
import { I18nextProvider } from "react-i18next";
import i18n from "./i18n";
import type { SupportedLanguage } from "./languages";

/**
 * Provides the i18next instance to the tree.
 * - Server: a per-request clone fixed to the resolved language (no shared
 *   mutable state between concurrent requests, no browser APIs).
 * - Browser: the global singleton (already initialised from <html lang>).
 */
export function I18nProvider({
  lang,
  children,
}: {
  lang: SupportedLanguage;
  children: React.ReactNode;
}) {
  const instance = useMemo(() => {
    if (typeof window === "undefined") {
      const clone = i18n.cloneInstance({ lng: lang, initImmediate: false });
      void clone.changeLanguage(lang);
      return clone;
    }
    if (i18n.language !== lang && !i18n.language?.startsWith(lang)) {
      // Should not happen (i18n reads <html lang>), kept as a safety net.
      void i18n.changeLanguage(lang);
    }
    return i18n;
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return <I18nextProvider i18n={instance}>{children}</I18nextProvider>;
}
