"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { AlertTriangle, TrendingDown, Target, ShieldAlert } from "lucide-react";
import { EmptyState } from "../../../../core/ui";
import { PayslipAnomaly } from "../../domain/types";

interface AnomalyListProps {
  anomalies: PayslipAnomaly[];
}

const severityStyles: Record<string, string> = {
  low: "border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400",
  medium:
    "border-orange-200 dark:border-orange-500/30 bg-orange-50 dark:bg-orange-500/10 text-orange-700 dark:text-orange-400",
  high: "border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-400",
};

const typeIcon: Record<string, React.ReactNode> = {
  flat_net: <ShieldAlert size={18} />,
  net_deviation: <TrendingDown size={18} />,
  target_shortfall: <Target size={18} />,
};

/**
 * Color-coded (by severity) list of anomalies detected across the user's
 * payslip history: flat net, deviation from average, target shortfall.
 */
const AnomalyList: React.FC<AnomalyListProps> = ({ anomalies }) => {
  const { t, i18n } = useTranslation();

  if (anomalies.length === 0) {
    return (
      <EmptyState
        message={t(
          "payslips.no_anomalies",
          "Nessuna anomalia rilevata nello storico delle buste paga."
        )}
        icon={<AlertTriangle size={40} strokeWidth={1.5} />}
      />
    );
  }

  return (
    <div className="space-y-3">
      {anomalies.map((anomaly, idx) => (
        <div
          key={idx}
          className={`flex items-start gap-3 p-4 rounded-xl border ${severityStyles[anomaly.severity]}`}
        >
          <div className="mt-0.5">{typeIcon[anomaly.type] || <AlertTriangle size={18} />}</div>
          <div className="flex-1">
            <div className="flex items-center gap-2 flex-wrap">
              <span className="text-xs font-bold uppercase tracking-wide">
                {t(`payslips.anomaly_type.${anomaly.type}`, anomaly.type)}
              </span>
              <span className="text-xs opacity-70">
                {new Date(anomaly.month).toLocaleDateString(i18n.language, {
                  month: "long",
                  year: "numeric",
                })}
              </span>
              <span className="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-white/60 dark:bg-black/20">
                {t(`payslips.severity.${anomaly.severity}`, anomaly.severity)}
              </span>
            </div>
            <p className="text-sm mt-1 opacity-90">{anomaly.description}</p>
          </div>
        </div>
      ))}
    </div>
  );
};

export default AnomalyList;
