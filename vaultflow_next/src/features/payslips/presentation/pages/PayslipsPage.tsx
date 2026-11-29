"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { FileText, AlertTriangle } from "lucide-react";
import { FeatureHeader } from "../../../../core/ui";
import { usePayslips } from "../../application/usePayslips";
import PayslipUpload from "../components/PayslipUpload";
import PayslipTimelineTable from "../components/PayslipTimelineTable";
import AnomalyList from "../components/AnomalyList";
import TargetNetWidget from "../components/TargetNetWidget";

const PayslipsPage: React.FC = () => {
  const { t } = useTranslation();
  const { payslips, anomalies, settings, loading, updateTargetNet } = usePayslips();

  return (
    <div className="space-y-8 animate-fade-in pb-24">
      <FeatureHeader
        icon={<FileText size={24} />}
        title={t("payslips.title", "Buste Paga")}
        subtitle={t(
          "payslips.subtitle",
          "Storico mensile e rilevamento anomalie (netto piatto, deviazioni, target)"
        )}
        color="purple"
      />

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <PayslipUpload />
        <TargetNetWidget settings={settings} onSave={updateTargetNet} />
      </div>

      <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
        <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4">
          {t("payslips.timeline_title", "Timeline Mensile")}
        </h3>
        {loading ? (
          <p className="text-sm text-slate-400">{t("common.loading", "Caricamento...")}</p>
        ) : (
          <PayslipTimelineTable payslips={payslips} anomalies={anomalies} />
        )}
      </div>

      <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
        <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center gap-2">
          <AlertTriangle size={20} className="text-rose-500" />
          {t("payslips.anomalies_title", "Anomalie Rilevate")}
        </h3>
        <AnomalyList anomalies={anomalies} />
      </div>
    </div>
  );
};

export default PayslipsPage;
