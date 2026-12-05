"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { Calendar, Check, AlertCircle } from "lucide-react";
import { useTax } from "../../application/useTax";

const TaxCalendar: React.FC = () => {
  const { getUpcomingDeadlines, markDeadlinePaid } = useTax();
  const { t } = useTranslation();
  const deadlines = getUpcomingDeadlines();

  if (deadlines.length === 0) {
    return (
      <div className="p-4 text-center text-slate-400">
        <Calendar size={32} className="mx-auto mb-2 opacity-50" />
        <p>{t("tax.no_deadlines", "Nessuna scadenza fiscale")}</p>
      </div>
    );
  }

  return (
    <div className="space-y-3">
      {deadlines.slice(0, 5).map((deadline) => {
        const date = new Date(deadline.date);
        const isUrgent = date.getTime() - Date.now() < 7 * 24 * 60 * 60 * 1000; // 7 days

        return (
          <div
            key={deadline.id}
            className={`p-4 rounded-xl border ${
              isUrgent
                ? "bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-800"
                : "bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700"
            }`}
          >
            <div className="flex justify-between items-start">
              <div>
                <div className="flex items-center gap-2">
                  {isUrgent && (
                    <AlertCircle size={14} className="text-rose-500" />
                  )}
                  <h4 className="font-bold text-slate-800 dark:text-white">
                    {deadline.name}
                  </h4>
                </div>
                <p className="text-xs text-slate-500 mt-1">
                  {date.toLocaleDateString("it-IT", {
                    day: "numeric",
                    month: "long",
                    year: "numeric",
                  })}
                </p>
              </div>
              <button
                onClick={() => markDeadlinePaid(deadline.id)}
                className="p-2 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-200 dark:hover:bg-emerald-900/50 transition-colors"
                title={t("tax.mark_paid", "Segna come pagato")}
              >
                <Check size={16} />
              </button>
            </div>
          </div>
        );
      })}
    </div>
  );
};

export default TaxCalendar;
