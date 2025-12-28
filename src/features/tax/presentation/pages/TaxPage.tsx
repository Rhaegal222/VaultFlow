import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Calculator, Calendar, Receipt, Plus, ChevronDown } from "lucide-react";
import { useTax } from "../../application/useTax";
import { formatCurrency } from "../../../../shared/utils";
import TaxCalendar from "../components/TaxCalendar";
import { Button, ModalLayout, FeatureHeader } from "../../../../core/ui";

const TaxPage: React.FC = () => {
  const { t, i18n } = useTranslation();
  const { estimateTax, getAnnualGrossIncome, deductibles, addDeadline } =
    useTax();

  const [isDeadlineModalOpen, setIsDeadlineModalOpen] = useState(false);
  const [deadlineName, setDeadlineName] = useState("");
  const [deadlineDate, setDeadlineDate] = useState("");
  const [deadlineType, setDeadlineType] = useState<
    "IMU" | "TARI" | "IRPEF" | "IVA" | "OTHER"
  >("IMU");

  const annualIncome = getAnnualGrossIncome();
  const { tax, effectiveRate } = estimateTax(annualIncome);
  const totalDeductions = deductibles.reduce((sum, d) => sum + d.amount, 0);

  const handleAddDeadline = () => {
    if (!deadlineName || !deadlineDate) return;
    addDeadline({
      name: deadlineName,
      date: deadlineDate,
      type: deadlineType,
      isPaid: false,
    });
    setIsDeadlineModalOpen(false);
    setDeadlineName("");
    setDeadlineDate("");
  };

  return (
    <div className="space-y-8 animate-fade-in pb-24">
      {/* Header */}
      <FeatureHeader
        icon={<Receipt size={24} />}
        title={t("tax.title", "Tax Vault")}
        subtitle={t("tax.subtitle", "Gestione fiscale e scadenze")}
        color="rose"
        actions={
          <Button onClick={() => setIsDeadlineModalOpen(true)}>
            <Plus size={20} className="mr-2" />
            {t("tax.add_deadline", "Aggiungi Scadenza")}
          </Button>
        }
      />

      {/* Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <SummaryCard
          icon={<Calculator />}
          title={t("tax.estimated_irpef", "IRPEF Stimata")}
          value={formatCurrency(tax, i18n.language)}
          subtitle={`${effectiveRate}% ${t("tax.effective", "effettivo")}`}
          color="rose"
        />
        <SummaryCard
          icon={<Receipt />}
          title={t("tax.total_deductions", "Detrazioni Totali")}
          value={formatCurrency(totalDeductions, i18n.language)}
          subtitle={`${deductibles.length} ${t("tax.items", "voci")}`}
          color="emerald"
        />
        <SummaryCard
          icon={<Calendar />}
          title={t("tax.net_after_tax", "Netto Dopo Tasse")}
          value={formatCurrency(annualIncome - tax, i18n.language)}
          subtitle={t("tax.annual", "Annuale")}
          color="blue"
        />
      </div>

      {/* Main Content */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Tax Calendar */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center gap-2">
            <Calendar size={20} className="text-rose-500" />
            {t("tax.calendar_title", "Scadenze Fiscali")}
          </h3>
          <TaxCalendar />
        </div>

        {/* IRPEF Breakdown */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4">
            {t("tax.irpef_breakdown", "Dettaglio IRPEF")}
          </h3>
          <div className="space-y-4">
            <div className="flex justify-between py-3 border-b border-slate-100 dark:border-slate-800">
              <span className="text-slate-500">
                {t("tax.gross_income", "Reddito Lordo")}
              </span>
              <span className="font-bold">
                {formatCurrency(annualIncome, i18n.language)}
              </span>
            </div>
            <div className="flex justify-between py-3 border-b border-slate-100 dark:border-slate-800">
              <span className="text-slate-500">
                {t("tax.irpef_before", "IRPEF Lorda")}
              </span>
              <span className="font-bold text-rose-500">
                {formatCurrency(tax, i18n.language)}
              </span>
            </div>
            <div className="flex justify-between py-3 border-b border-slate-100 dark:border-slate-800">
              <span className="text-slate-500">
                {t("tax.deductions_credit", "Credito Detrazioni")}
              </span>
              <span className="font-bold text-emerald-500">
                -{formatCurrency(totalDeductions * 0.19, i18n.language)}
              </span>
            </div>
            <div className="flex justify-between py-3 bg-slate-50 dark:bg-slate-800/50 rounded-lg px-3">
              <span className="font-bold">
                {t("tax.net_income", "Reddito Netto")}
              </span>
              <span className="font-bold text-blue-600 dark:text-blue-400">
                {formatCurrency(annualIncome - tax, i18n.language)}
              </span>
            </div>
          </div>
        </div>
      </div>

      {/* Add Deadline Modal */}
      <ModalLayout
        isOpen={isDeadlineModalOpen}
        onClose={() => setIsDeadlineModalOpen(false)}
        title={t("tax.add_deadline", "Aggiungi Scadenza")}
      >
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
              {t("common.name", "Nome")}
            </label>
            <input
              type="text"
              className="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-lg p-3 outline-none focus:ring-2 focus:ring-rose-500"
              value={deadlineName}
              onChange={(e) => setDeadlineName(e.target.value)}
              placeholder="es. IMU Prima Rata"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
              {t("common.date", "Data")}
            </label>
            <input
              type="date"
              className="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-rose-500/30 focus:border-rose-500 hover:border-slate-400 dark:hover:border-slate-600 transition-all cursor-pointer"
              value={deadlineDate}
              onChange={(e) => setDeadlineDate(e.target.value)}
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
              {t("common.type", "Tipo")}
            </label>
            <div className="relative">
              <select
                className="appearance-none w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 pr-10 text-sm outline-none focus:ring-2 focus:ring-rose-500/30 focus:border-rose-500 hover:border-slate-400 dark:hover:border-slate-600 transition-all cursor-pointer"
                value={deadlineType}
                onChange={(e) => setDeadlineType(e.target.value as any)}
              >
                <option value="IMU">IMU</option>
                <option value="TARI">TARI</option>
                <option value="IRPEF">IRPEF</option>
                <option value="IVA">IVA</option>
                <option value="OTHER">{t("common.other", "Altro")}</option>
              </select>
              <ChevronDown
                className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                size={16}
              />
            </div>
          </div>
          <Button className="w-full mt-4" onClick={handleAddDeadline}>
            {t("common.save", "Salva")}
          </Button>
        </div>
      </ModalLayout>
    </div>
  );
};

// Summary Card Component
const SummaryCard = ({
  icon,
  title,
  value,
  subtitle,
  color,
}: {
  icon: React.ReactNode;
  title: string;
  value: string;
  subtitle: string;
  color: "rose" | "emerald" | "blue";
}) => {
  const colorStyles = {
    rose: "bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400",
    emerald:
      "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400",
    blue: "bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400",
  };

  return (
    <div className="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-100 dark:border-slate-800 shadow-sm">
      <div className="flex items-center gap-3 mb-3">
        <div className={`p-2 rounded-xl ${colorStyles[color]}`}>{icon}</div>
        <span className="text-xs font-bold text-slate-500 uppercase">
          {title}
        </span>
      </div>
      <div className="text-2xl font-bold text-slate-900 dark:text-white">
        {value}
      </div>
      <div className="text-xs text-slate-400 mt-1">{subtitle}</div>
    </div>
  );
};

export default TaxPage;
