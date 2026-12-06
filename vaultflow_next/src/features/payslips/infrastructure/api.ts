import { apiClient } from "../../../services/api";
import {
  ApiEnvelope,
  Payslip,
  PayslipAnomaly,
  PayslipSettings,
  PayslipUploadInput,
} from "../domain/types";

export const PAYSLIP_ENDPOINTS = {
  LIST: "/payslips",
  UPLOAD: "/payslips",
  ANOMALIES: "/payslips/anomalies",
  SETTINGS: "/payslips/settings",
};

/**
 * Payslip Tracker API Client
 * Thin wrapper around the shared apiClient, mirroring subscriptionService's
 * pattern of a typed method per endpoint.
 */
export const payslipsApi = {
  async list(): Promise<Payslip[]> {
    const response = await apiClient.get<ApiEnvelope<Payslip[]>>(
      PAYSLIP_ENDPOINTS.LIST
    );
    return response.data;
  },

  async upload(input: PayslipUploadInput): Promise<Payslip> {
    const response = await apiClient.post<ApiEnvelope<Payslip>>(
      PAYSLIP_ENDPOINTS.UPLOAD,
      input
    );
    return response.data;
  },

  async anomalies(): Promise<PayslipAnomaly[]> {
    const response = await apiClient.get<ApiEnvelope<PayslipAnomaly[]>>(
      PAYSLIP_ENDPOINTS.ANOMALIES
    );
    return response.data;
  },

  async getSettings(): Promise<PayslipSettings | null> {
    const response = await apiClient.get<ApiEnvelope<PayslipSettings | null>>(
      PAYSLIP_ENDPOINTS.SETTINGS
    );
    return response.data;
  },

  async updateSettings(
    payload: Partial<
      Pick<
        PayslipSettings,
        | "target_net_amount"
        | "deviation_threshold_percent"
        | "shortfall_threshold_percent"
      >
    >
  ): Promise<PayslipSettings> {
    const response = await apiClient.put<ApiEnvelope<PayslipSettings>>(
      PAYSLIP_ENDPOINTS.SETTINGS,
      payload
    );
    return response.data;
  },
};
