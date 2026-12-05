/**
 * Payslip Tracker Types
 *
 * Recurring version of the manual "upload buste paga PDFs, extract
 * gross/net/hours, flag anomalies" forensic pass: upload a payslip's
 * extracted text, keep a monthly timeline, and surface anomalies.
 */

export interface Payslip {
  id: string;
  user_id: string;
  month: string; // ISO date, first day of the month (YYYY-MM-DD)
  employer: string;
  gross_amount: string | number;
  net_amount: string | number;
  worked_hours: string | number | null;
  inps_contribution: string | number | null;
  irpef_withholding: string | number | null;
  raw_extracted_json: Record<string, unknown> | null;
  source_file_name: string | null;
  created_at: string;
  updated_at: string;
}

export type AnomalySeverity = "low" | "medium" | "high";

export type AnomalyType = "flat_net" | "net_deviation" | "target_shortfall";

export interface PayslipAnomaly {
  type: AnomalyType;
  month: string; // ISO date
  month_range?: [string, string];
  severity: AnomalySeverity;
  description: string;
  payslip_ids: string[];
}

export interface PayslipSettings {
  id: string;
  user_id: string;
  target_net_amount: string | number | null;
  deviation_threshold_percent: string | number;
  shortfall_threshold_percent: string | number;
}

export interface PayslipUploadInput {
  text: string;
  source_file_name?: string;
}

export interface ApiEnvelope<T> {
  success: boolean;
  message: string;
  data: T;
}
