"use client";

import React, { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { Newspaper, ExternalLink } from "lucide-react";
import {
  fetchFinancialInsights,
  FinancialInsight,
} from "../../../../services/insightsService";
import { EmptyState } from "../../../../core/ui";

const CATEGORY_STYLES: Record<FinancialInsight["category"], string> = {
  NORMATIVA: "bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400",
  STRATEGIA:
    "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400",
  AGEVOLAZIONE:
    "bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400",
  TASSAZIONE: "bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400",
  ALTRO: "bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400",
};

/**
 * Read-only list of tax/regulation/strategy news collected by the backend.
 * These are suggestions to review, not applied automatically to any
 * calculation in the app (see
 * vaultflow_backend/app/Console/Commands/FetchFinancialInsights.php).
 */
const InsightsFeed: React.FC = () => {
  const { t } = useTranslation();
  const [insights, setInsights] = useState<FinancialInsight[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchFinancialInsights()
      .then(setInsights)
      .finally(() => setLoading(false));
  }, []);

  if (loading) return null;

  return (
    <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
      <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-1 flex items-center gap-2">
        <Newspaper size={20} className="text-blue-500" />
        {t("tax.insights_title", "Suggestions to Review")}
      </h3>
      <p className="text-xs text-slate-400 mb-4">
        {t(
          "tax.insights_disclaimer",
          "Automatically collected from official sources and summarized by AI — always verify before acting on them."
        )}
      </p>

      {insights.length === 0 ? (
        <EmptyState
          message={t(
            "tax.insights_empty",
            "No suggestions collected yet. Check back after the next scheduled update."
          )}
        />
      ) : (
        <div className="space-y-3">
          {insights.map((insight) => (
            <a
              key={insight.id}
              href={insight.source_url}
              target="_blank"
              rel="noopener noreferrer"
              className="block p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
            >
              <div className="flex items-center justify-between gap-2 mb-1">
                <span
                  className={`text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full ${
                    CATEGORY_STYLES[insight.category]
                  }`}
                >
                  {insight.category}
                </span>
                <ExternalLink size={14} className="text-slate-400 shrink-0" />
              </div>
              <p className="text-sm font-bold text-slate-800 dark:text-white">
                {insight.title}
              </p>
              {insight.summary && (
                <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                  {insight.summary}
                </p>
              )}
              <p className="text-[10px] text-slate-400 mt-2">
                {insight.source_name}
              </p>
            </a>
          ))}
        </div>
      )}
    </div>
  );
};

export default InsightsFeed;
