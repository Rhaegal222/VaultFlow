"use client";

/**
 * Export Analytics Component
 *
 * Provides CSV and JSON export functionality for analytics data.
 */

import React, { useState } from "react";
import { FileJson, FileSpreadsheet, FileText } from "lucide-react";
import { useAnalytics } from "../../application/useAnalytics";
import { useProjections } from "../../application/useProjections";
import { useTranslation } from "react-i18next";
import { useFinance } from "../../../../context/FinanceContext";
import Button from "../../../../core/ui/Button";
import apiClient from "../../../../services/api/apiClient";

const ExportAnalytics: React.FC = () => {
  const { t } = useTranslation();
  const { activeYear } = useFinance();
  const {
    getNetWorthHistory,
    getActualSpendingByCategory,
    getSummary,
    getRealSavingsRate,
  } = useAnalytics();
  const {
    getNetWorthProjection,
    getGoalProjections,
    getDebtPayoffProjections,
  } = useProjections();

  const [isExporting, setIsExporting] = useState(false);
  const [isExportingPdf, setIsExportingPdf] = useState(false);

  const generateExportData = () => {
    return {
      meta: {
        exportDate: new Date().toISOString(),
        year: activeYear,
        type: "VaultFlow Analytics Export",
      },
      summary: getSummary(),
      savingsRate: getRealSavingsRate(6),
      netWorthHistory: getNetWorthHistory("all"),
      spendingBreakdown: getActualSpendingByCategory(12),
      projections: {
        netWorth: getNetWorthProjection(12),
        goals: getGoalProjections(),
        debts: getDebtPayoffProjections(),
      },
    };
  };

  const exportAsJSON = () => {
    setIsExporting(true);
    try {
      const data = generateExportData();
      const blob = new Blob([JSON.stringify(data, null, 2)], {
        type: "application/json",
      });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `vaultflow-analytics-${activeYear}.json`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } finally {
      setIsExporting(false);
    }
  };

  const exportAsCSV = () => {
    setIsExporting(true);
    try {
      const data = generateExportData();

      // Build CSV content
      let csv = "";

      // Summary section
      csv += "=== RIEPILOGO ===\n";
      csv += `Patrimonio Netto,${data.summary.currentNetWorth}\n`;
      csv += `Variazione %,${data.summary.netWorthChangePercent}\n`;
      csv += `Risparmio Medio Mensile,${data.summary.avgMonthlySavings}\n`;
      csv += `Categoria Top,${data.summary.topSpendingCategory}\n`;
      csv += `Tasso Risparmio (6m),${data.savingsRate}%\n`;
      csv += "\n";

      // Net Worth History
      csv += "=== STORICO PATRIMONIO ===\n";
      csv += "Data,Assets,Fondi,Debiti,Patrimonio Netto\n";
      data.netWorthHistory.forEach((h) => {
        csv += `${h.date},${h.totalAssets},${h.totalFunds},${h.totalDebt},${h.netWorth}\n`;
      });
      csv += "\n";

      // Spending Breakdown
      csv += "=== RIPARTIZIONE SPESE (12m) ===\n";
      csv += "Categoria,Importo,Percentuale\n";
      data.spendingBreakdown.forEach((s) => {
        csv += `${s.name},${s.amount},${s.percentage}%\n`;
      });
      csv += "\n";

      // Projections
      csv += "=== PROIEZIONI PATRIMONIO ===\n";
      csv += "Data,Patrimonio,Stima Bassa,Stima Alta,Proiettato\n";
      data.projections.netWorth.forEach((p) => {
        csv += `${p.date},${p.netWorth},${p.confidenceLow || ""},${
          p.confidenceHigh || ""
        },${p.isProjected ? "Si" : "No"}\n`;
      });

      const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `vaultflow-analytics-${activeYear}.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } finally {
      setIsExporting(false);
    }
  };

  /**
   * Downloads the backend-generated "net worth & transaction summary" PDF
   * dossier — a professional-facing document meant for an accountant or
   * consultant, as opposed to the raw CSV/JSON dumps above.
   */
  const exportAsPdf = async () => {
    setIsExportingPdf(true);
    try {
      const blob = await apiClient.getBlob("/exports/dossier");
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `vaultflow-riepilogo-commercialista-${activeYear}.pdf`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } catch (error) {
      console.error("Failed to export PDF dossier", error);
    } finally {
      setIsExportingPdf(false);
    }
  };

  return (
    <div className="flex items-center gap-2">
      <Button
        variant="secondary"
        size="sm"
        icon={<FileText size={14} />}
        onClick={exportAsPdf}
        disabled={isExportingPdf}
      >
        {t("analytics.export_for_accountant", "Esporta per il commercialista")}
      </Button>
      <Button
        variant="secondary"
        size="sm"
        icon={<FileSpreadsheet size={14} />}
        onClick={exportAsCSV}
        disabled={isExporting}
      >
        CSV
      </Button>
      <Button
        variant="secondary"
        size="sm"
        icon={<FileJson size={14} />}
        onClick={exportAsJSON}
        disabled={isExporting}
      >
        JSON
      </Button>
    </div>
  );
};

export default ExportAnalytics;
