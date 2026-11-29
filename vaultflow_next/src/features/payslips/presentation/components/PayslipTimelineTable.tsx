"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { formatCurrency } from "../../../../shared/utils";
import { Payslip, PayslipAnomaly } from "../../domain/types";
import { EmptyState } from "../../../../core/ui";

interface PayslipTimelineTableProps {
  payslips: Payslip[];
  anomalies: PayslipAnomaly[];
}

const severityDot: Record<string, string> = {
  low: "bg-amber-400",
  medium: "bg-orange-500",
  high: "bg-rose-500",
};

/**
 * Monthly timeline of gross/net/hours, most recent first, with inline
 * anomaly flags color-coded by severity.
 */
const PayslipTimelineTable: React.FC<PayslipTimelineTableProps> = ({
  payslips,
  anomalies,
}) => {
  const { t, i18n } = useTranslation();

  if (payslips.length === 0) {
    return (
      <EmptyState
        message={t(
          "payslips.empty",
          "Nessuna busta paga caricata. Caricane una per iniziare a tracciare lo storico."
        )}
      />
    );
  }

  const sorted = [...payslips].sort((a, b) => (a.month < b.month ? 1 : -1));

  const anomaliesForMonth = (month: string) =>
    anomalies.filter((a) => a.month.slice(0, 7) === month.slice(0, 7));

  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-[10px] uppercase font-bold text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">
            <th className="py-2 pr-4">{t("payslips.table.month", "Mese")}</th>
            <th className="py-2 pr-4">{t("payslips.table.employer", "Datore")}</th>
            <th className="py-2 pr-4 text-right">{t("payslips.table.gross", "Lordo")}</th>
            <th className="py-2 pr-4 text-right">{t("payslips.table.net", "Netto")}</th>
            <th className="py-2 pr-4 text-right">{t("payslips.table.hours", "Ore")}</th>
            <th className="py-2 pr-4">{t("payslips.table.anomalies", "Anomalie")}</th>
          </tr>
        </thead>
        <tbody>
          {sorted.map((payslip) => {
            const monthAnomalies = anomaliesForMonth(payslip.month);
            const highestSeverity = monthAnomalies.reduce<
              "low" | "medium" | "high" | null
            >((acc, a) => {
              if (a.severity === "high") return "high";
              if (a.severity === "medium" && acc !== "high") return "medium";
              if (!acc) return a.severity;
              return acc;
            }, null);

            return (
              <tr
                key={payslip.id}
                className={`border-b border-slate-50 dark:border-slate-800/50 ${
                  highestSeverity ? "bg-rose-50/40 dark:bg-rose-500/5" : ""
                }`}
              >
                <td className="py-3 pr-4 font-bold text-slate-800 dark:text-white">
                  {new Date(payslip.month).toLocaleDateString(i18n.language, {
                    month: "long",
                    year: "numeric",
                  })}
                </td>
                <td className="py-3 pr-4 text-slate-500 dark:text-slate-400">
                  {payslip.employer}
                </td>
                <td className="py-3 pr-4 text-right font-medium">
                  {formatCurrency(Number(payslip.gross_amount))}
                </td>
                <td className="py-3 pr-4 text-right font-bold text-blue-600 dark:text-blue-400">
                  {formatCurrency(Number(payslip.net_amount))}
                </td>
                <td className="py-3 pr-4 text-right text-slate-500 dark:text-slate-400">
                  {payslip.worked_hours ? Number(payslip.worked_hours).toFixed(1) : "—"}
                </td>
                <td className="py-3 pr-4">
                  {monthAnomalies.length === 0 ? (
                    <span className="text-slate-300 dark:text-slate-700">—</span>
                  ) : (
                    <div className="flex flex-wrap gap-1.5">
                      {monthAnomalies.map((a, idx) => (
                        <span
                          key={idx}
                          title={a.description}
                          className="inline-flex items-center gap-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"
                        >
                          <span
                            className={`w-1.5 h-1.5 rounded-full ${severityDot[a.severity]}`}
                          />
                          {t(`payslips.anomaly_type.${a.type}`, a.type)}
                        </span>
                      ))}
                    </div>
                  )}
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
};

export default PayslipTimelineTable;
