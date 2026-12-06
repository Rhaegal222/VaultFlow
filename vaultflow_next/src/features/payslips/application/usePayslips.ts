"use client";

/**
 * Payslips Application Hook
 * Clean Architecture: Application Layer
 *
 * Encapsulates payslip upload, history and anomaly-detection operations
 * for use by presentation components.
 */

import { useCallback, useEffect, useState } from "react";
import { payslipsApi } from "../infrastructure/api";
import {
  Payslip,
  PayslipAnomaly,
  PayslipSettings,
  PayslipUploadInput,
} from "../domain/types";

export type PayslipUploadStatus =
  | "idle"
  | "uploading"
  | "success"
  | "error";

export const usePayslips = () => {
  const [payslips, setPayslips] = useState<Payslip[]>([]);
  const [anomalies, setAnomalies] = useState<PayslipAnomaly[]>([]);
  const [settings, setSettings] = useState<PayslipSettings | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [uploadStatus, setUploadStatus] = useState<PayslipUploadStatus>("idle");

  const refresh = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [payslipList, anomalyList, currentSettings] = await Promise.all([
        payslipsApi.list(),
        payslipsApi.anomalies(),
        payslipsApi.getSettings().catch(() => null),
      ]);
      setPayslips(payslipList);
      setAnomalies(anomalyList);
      setSettings(currentSettings);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Errore di rete");
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    refresh();
  }, [refresh]);

  const uploadPayslip = useCallback(
    async (input: PayslipUploadInput) => {
      setUploadStatus("uploading");
      setError(null);
      try {
        await payslipsApi.upload(input);
        setUploadStatus("success");
        await refresh();
        return true;
      } catch (err) {
        setUploadStatus("error");
        setError(
          err instanceof Error
            ? err.message
            : "Impossibile elaborare la busta paga"
        );
        return false;
      }
    },
    [refresh]
  );

  const updateTargetNet = useCallback(
    async (targetNetAmount: number | null) => {
      try {
        const updated = await payslipsApi.updateSettings({
          target_net_amount: targetNetAmount,
        });
        setSettings(updated);
        await refresh();
        return true;
      } catch (err) {
        setError(
          err instanceof Error ? err.message : "Impossibile salvare il target"
        );
        return false;
      }
    },
    [refresh]
  );

  const getAnomaliesForMonth = useCallback(
    (month: string) => anomalies.filter((a) => a.month.slice(0, 7) === month.slice(0, 7)),
    [anomalies]
  );

  const resetUploadStatus = useCallback(() => setUploadStatus("idle"), []);

  return {
    // Data
    payslips,
    anomalies,
    settings,
    loading,
    error,
    uploadStatus,

    // Selectors
    getAnomaliesForMonth,

    // Actions
    refresh,
    uploadPayslip,
    updateTargetNet,
    resetUploadStatus,
  };
};
