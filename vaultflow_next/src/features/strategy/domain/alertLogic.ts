/**
 * Strategy Alert Logic - Step-based
 * Domain Layer - Pure functions for evaluating step alerts
 */

import { AppConfiguration } from "../../../types";
import { StrategyStep } from "./types";
import { StepAlertResult, StepAlertType } from "./alertTypes";

/**
 * Evaluate alert for a single strategy step
 */
export const evaluateStepAlert = (
  step: StrategyStep,
  config: AppConfiguration,
  globalBalances: {
    funds: Record<string, number>;
    assets: Record<string, number>;
  },
  currentMonth: number
): StepAlertResult | null => {
  if (!step.alert?.enabled) return null;

  const alertType = step.alert.type;
  let targetId = "";
  let targetName = "";
  let currentValue = 0;
  let isTriggered = false;
  let message = "";

  // Determine target (asset or fund)
  if (step.flow.toAccountId) {
    // Asset target
    targetId = step.flow.toAccountId;
    const asset = config.assets.find((a) => a.id === targetId);
    if (!asset) return null;

    targetName = asset.name;
    currentValue = globalBalances.assets[targetId] || 0;

    if (alertType === "BELOW_THRESHOLD") {
      const threshold = step.alert.threshold || 0;
      isTriggered = currentValue < threshold;
      message = `⬇️ ${targetName}: ${formatCurrency(
        currentValue
      )} < ${formatCurrency(threshold)}`;
    } else if (alertType === "ABOVE_THRESHOLD") {
      const threshold = step.alert.threshold || 0;
      isTriggered = currentValue > threshold;
      message = `⬆️ ${targetName}: ${formatCurrency(
        currentValue
      )} > ${formatCurrency(threshold)}`;
    }
  } else if (step.flow.fundId) {
    // Fund target
    targetId = step.flow.fundId;
    const fund = config.sinkingFunds.find((f) => f.id === targetId);
    if (!fund) return null;

    targetName = fund.name;
    currentValue = globalBalances.funds[targetId] || 0;

    if (alertType === "QUOTA_NOT_ALLOCATED") {
      // Check if fund was allocated this month (check lastAllocated)
      const expectedLastAllocated = formatYearMonth(
        new Date().getFullYear(),
        currentMonth
      );
      isTriggered = fund.lastAllocated !== expectedLastAllocated;
      message = `❌ ${targetName}: Quota mensile non allocata`;
    } else if (alertType === "QUOTA_ALLOCATED") {
      const expectedLastAllocated = formatYearMonth(
        new Date().getFullYear(),
        currentMonth
      );
      isTriggered = fund.lastAllocated === expectedLastAllocated;
      message = `✅ ${targetName}: Quota mensile allocata`;
    } else if (alertType === "TARGET_REACHED") {
      const target = fund.targetAmount || 0;
      isTriggered = target > 0 && currentValue >= target;
      message = `🎯 ${targetName}: Target raggiunto! (${formatCurrency(
        currentValue
      )} / ${formatCurrency(target)})`;
    }
  }

  if (!isTriggered) return null;

  return {
    stepId: step.id,
    stepLabel: step.label,
    targetId,
    targetName,
    alertType,
    severity: step.alert.severity,
    message,
    currentValue,
    threshold: step.alert.threshold,
    isTriggered,
  };
};

/**
 * Evaluate all step alerts for a strategy
 */
export const evaluateAllStepAlerts = (
  steps: StrategyStep[],
  config: AppConfiguration,
  globalBalances: {
    funds: Record<string, number>;
    assets: Record<string, number>;
  },
  currentMonth: number
): StepAlertResult[] => {
  const alerts: StepAlertResult[] = [];

  for (const step of steps) {
    const alert = evaluateStepAlert(step, config, globalBalances, currentMonth);
    if (alert) {
      alerts.push(alert);
    }
  }

  // Sort by severity: error > warning > info > success
  const severityOrder = { error: 0, warning: 1, info: 2, success: 3 };
  return alerts.sort(
    (a, b) => severityOrder[a.severity] - severityOrder[b.severity]
  );
};

// Helper: Format currency
const formatCurrency = (value: number): string => {
  return new Intl.NumberFormat("it-IT", {
    style: "currency",
    currency: "EUR",
  }).format(value);
};

// Helper: Format year-month string
const formatYearMonth = (year: number, month: number): string => {
  return `${year}-${String(month + 1).padStart(2, "0")}`;
};
