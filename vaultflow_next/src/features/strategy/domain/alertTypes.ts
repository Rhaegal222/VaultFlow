/**
 * Strategy Alert Types - Simplified
 * Alerts are tied to individual steps and their target asset/fund
 */

export type AlertSeverity = "error" | "warning" | "success" | "info";

/**
 * Alert types for Assets
 */
export type AssetAlertType = "BELOW_THRESHOLD" | "ABOVE_THRESHOLD";

/**
 * Alert types for Funds
 */
export type FundAlertType =
  | "QUOTA_NOT_ALLOCATED"
  | "QUOTA_ALLOCATED"
  | "TARGET_REACHED";

/**
 * Combined alert types
 */
export type StepAlertType = AssetAlertType | FundAlertType;

/**
 * Alert configuration attached to a strategy step
 */
export interface StepAlertConfig {
  enabled: boolean;
  type: StepAlertType;
  threshold?: number; // Only for BELOW/ABOVE_THRESHOLD
  severity: AlertSeverity;
}

/**
 * Evaluated alert result
 */
export interface StepAlertResult {
  stepId: string;
  stepLabel: string;
  targetId: string;
  targetName: string;
  alertType: StepAlertType;
  severity: AlertSeverity;
  message: string;
  currentValue: number;
  threshold?: number;
  isTriggered: boolean;
}

/**
 * Default alert configs by type
 */
export const getDefaultAlertConfig = (
  type: StepAlertType
): Partial<StepAlertConfig> => {
  switch (type) {
    case "BELOW_THRESHOLD":
      return { severity: "error", threshold: 0 };
    case "ABOVE_THRESHOLD":
      return { severity: "warning", threshold: 0 };
    case "QUOTA_NOT_ALLOCATED":
      return { severity: "error" };
    case "QUOTA_ALLOCATED":
      return { severity: "success" };
    case "TARGET_REACHED":
      return { severity: "success" };
    default:
      return { severity: "info" };
  }
};

/**
 * Alert type labels (Italian)
 */
export const ALERT_TYPE_LABELS: Record<StepAlertType, string> = {
  BELOW_THRESHOLD: "Sotto soglia",
  ABOVE_THRESHOLD: "Sopra soglia",
  QUOTA_NOT_ALLOCATED: "Quota non versata",
  QUOTA_ALLOCATED: "Quota versata",
  TARGET_REACHED: "Target raggiunto",
};

/**
 * Alert type emojis
 */
export const ALERT_TYPE_EMOJIS: Record<StepAlertType, string> = {
  BELOW_THRESHOLD: "⬇️",
  ABOVE_THRESHOLD: "⬆️",
  QUOTA_NOT_ALLOCATED: "❌",
  QUOTA_ALLOCATED: "✅",
  TARGET_REACHED: "🎯",
};
