"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { Globe, DollarSign, Languages } from "lucide-react";
import { useFinance } from "../../../context/FinanceContext";
import { InfoBox, Select } from "../../../core/ui";

// Currency options
const CURRENCIES = [
  { value: "EUR", label: "€ Euro (EUR)" },
  { value: "USD", label: "$ US Dollar (USD)" },
  { value: "GBP", label: "£ British Pound (GBP)" },
  { value: "JPY", label: "¥ Japanese Yen (JPY)" },
  { value: "CHF", label: "Fr Swiss Franc (CHF)" },
];

// Country options
const COUNTRIES = [
  { value: "IT", label: "🇮🇹 Italia" },
  { value: "US", label: "🇺🇸 Stati Uniti" },
  { value: "DE", label: "🇩🇪 Germania" },
  { value: "FR", label: "🇫🇷 Francia" },
  { value: "ES", label: "🇪🇸 Spagna" },
  { value: "GB", label: "🇬🇧 Regno Unito" },
  { value: "CH", label: "🇨🇭 Svizzera" },
];

// Language options
const LANGUAGES = [
  { value: "it", label: "🇮🇹 Italiano" },
  { value: "en", label: "🇬🇧 English" },
  { value: "de", label: "🇩🇪 Deutsch" },
  { value: "es", label: "🇪🇸 Español" },
  { value: "fr", label: "🇫🇷 Français" },
];

export const StepRegion: React.FC = () => {
  const { t } = useTranslation();
  const { configuration, updateConfiguration } = useFinance();

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      {/* Header */}
      <div>
        <h3 className="text-lg font-bold text-slate-800 dark:text-white">
          {t("config.region.title", "Regione & Preferenze")}
        </h3>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          {t("config.region.subtitle", "Imposta paese, valuta e lingua")}
        </p>
      </div>

      <InfoBox>
        {t(
          "config.region.info",
          "Queste impostazioni influenzano il formato dei numeri, le regole fiscali e la lingua dell'interfaccia."
        )}
      </InfoBox>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Country Card */}
        <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800">
          <div className="flex items-center gap-3 mb-4">
            <div className="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400">
              <Globe size={20} />
            </div>
            <div>
              <h4 className="font-bold text-slate-900 dark:text-white">
                {t("config.region.country", "Paese")}
              </h4>
              <p className="text-xs text-slate-500">
                {t("config.region.country_hint", "Regole fiscali e formati")}
              </p>
            </div>
          </div>
          <Select
            value={configuration.country || "IT"}
            onChange={(e) => updateConfiguration({ country: e.target.value })}
            options={COUNTRIES}
          />
        </div>

        {/* Currency Card */}
        <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800">
          <div className="flex items-center gap-3 mb-4">
            <div className="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
              <DollarSign size={20} />
            </div>
            <div>
              <h4 className="font-bold text-slate-900 dark:text-white">
                {t("config.region.currency", "Valuta")}
              </h4>
              <p className="text-xs text-slate-500">
                {t("config.region.currency_hint", "Valuta predefinita")}
              </p>
            </div>
          </div>
          <Select
            value={configuration.currency || "EUR"}
            onChange={(e) => updateConfiguration({ currency: e.target.value })}
            options={CURRENCIES}
          />
        </div>
      </div>

      {/* Language Card - Full Width */}
      <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800">
        <div className="flex items-center gap-3 mb-4">
          <div className="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center text-purple-600 dark:text-purple-400">
            <Languages size={20} />
          </div>
          <div>
            <h4 className="font-bold text-slate-900 dark:text-white">
              {t("config.region.language", "Lingua")}
            </h4>
            <p className="text-xs text-slate-500">
              {t("config.region.language_hint", "Lingua dell'interfaccia")}
            </p>
          </div>
        </div>
        <Select
          value={configuration.language || "it"}
          onChange={(e) =>
            updateConfiguration({ language: e.target.value as any })
          }
          options={LANGUAGES}
        />
      </div>
    </div>
  );
};
