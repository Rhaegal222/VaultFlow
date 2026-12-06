"use client";

/**
 * Strategy Alerts Component
 * Displays active step-based alerts
 */

import React from "react";
import { useTranslation } from "react-i18next";
import { AlertCircle, AlertTriangle, CheckCircle2, Info } from "lucide-react";
import { StepAlertResult, AlertSeverity } from "../../domain/alertTypes";

interface StrategyAlertsProps {
  alerts: StepAlertResult[];
  compact?: boolean;
}

const getAlertStyles = (severity: AlertSeverity) => {
  switch (severity) {
    case "error":
      return {
        container:
          "bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800",
        icon: (
          <AlertCircle className="text-red-600 dark:text-red-400" size={18} />
        ),
        text: "text-red-800 dark:text-red-300",
      };
    case "warning":
      return {
        container:
          "bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800",
        icon: (
          <AlertTriangle
            className="text-amber-600 dark:text-amber-400"
            size={18}
          />
        ),
        text: "text-amber-800 dark:text-amber-300",
      };
    case "success":
      return {
        container:
          "bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800",
        icon: (
          <CheckCircle2
            className="text-emerald-600 dark:text-emerald-400"
            size={18}
          />
        ),
        text: "text-emerald-800 dark:text-emerald-300",
      };
    case "info":
    default:
      return {
        container:
          "bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800",
        icon: <Info className="text-blue-600 dark:text-blue-400" size={18} />,
        text: "text-blue-800 dark:text-blue-300",
      };
  }
};

const StrategyAlerts: React.FC<StrategyAlertsProps> = ({
  alerts,
  compact = false,
}) => {
  const { t } = useTranslation();

  if (alerts.length === 0) return null;

  return (
    <div className={compact ? "space-y-1" : "space-y-2"}>
      {alerts.map((alert) => {
        const styles = getAlertStyles(alert.severity);

        return (
          <div
            key={alert.stepId}
            className={`${styles.container} border rounded-lg ${
              compact ? "px-3 py-1.5" : "px-4 py-3"
            } flex items-center gap-3 transition-all`}
          >
            <div className="shrink-0">{styles.icon}</div>
            <div className="flex-1 min-w-0">
              <p
                className={`${styles.text} font-medium ${
                  compact ? "text-xs" : "text-sm"
                } truncate`}
              >
                {alert.message}
              </p>
              {!compact && (
                <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                  {alert.stepLabel}
                </p>
              )}
            </div>
          </div>
        );
      })}
    </div>
  );
};

/**
 * Compact alert badge for dashboard widgets
 */
export const AlertBadge: React.FC<{
  count: number;
  severity: AlertSeverity;
}> = ({ count, severity }) => {
  if (count === 0) return null;

  const colors = {
    error: "bg-red-500",
    warning: "bg-amber-500",
    success: "bg-emerald-500",
    info: "bg-blue-500",
  };

  return (
    <span
      className={`${colors[severity]} text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full`}
    >
      {count}
    </span>
  );
};

export default StrategyAlerts;
