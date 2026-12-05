"use client";

import React, { useEffect } from "react";
import { I18nProvider } from "@/core/i18n/I18nProvider";
import type { SupportedLanguage } from "@/core/i18n/languages";
import { FinanceProvider } from "@context/FinanceContext";
import { PrivacyProvider } from "@context/PrivacyContext";
import { SyncProvider } from "@context/SyncContext";
import { syncReferenceData } from "@services/referenceDataService";

/**
 * Global client providers (same nesting as the old App.tsx).
 * They live in the root layout, so in-memory vault state survives client-side
 * navigation between App Router pages exactly like it did with HashRouter.
 */
export default function Providers({
  lang,
  children,
}: {
  lang: SupportedLanguage;
  children: React.ReactNode;
}) {
  useEffect(() => {
    // Best-effort, offline-first refresh of bundled reference data
    // (bank CSV import profiles, tax brackets) from the backend.
    syncReferenceData();
  }, []);

  return (
    <I18nProvider lang={lang}>
      <PrivacyProvider>
        <FinanceProvider>
          <SyncProvider>{children}</SyncProvider>
        </FinanceProvider>
      </PrivacyProvider>
    </I18nProvider>
  );
}
