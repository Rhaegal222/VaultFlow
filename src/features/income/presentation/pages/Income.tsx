import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Plus, TrendingUp, CalendarRange } from "lucide-react";
import { useFinance } from "../../../../context/FinanceContext";
import { Button } from "../../../../core/ui";
import { formatCurrency } from "../../../../services/financeService";
import { IncomeSource } from "../../../../types";
import IncomeList from "../components/IncomeList";
import IncomeModal from "../components/IncomeModal";
import { it } from "../../locales/it";
import { en } from "../../locales/en";

const IncomePage: React.FC = () => {
  const { t, i18n } = useTranslation();

  // Load locales
  if (
    !i18n.hasResourceBundle("it", "translation") ||
    !i18n.getResource("it", "translation", "income")
  ) {
    i18n.addResourceBundle("it", "translation", { income: it }, true, true);
  }
  if (
    !i18n.hasResourceBundle("en", "translation") ||
    !i18n.getResource("en", "translation", "income")
  ) {
    i18n.addResourceBundle("en", "translation", { income: en }, true, true);
  }

  const { configuration } = useFinance();
  const incomes = configuration.incomeSources;

  // Modal State
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [selectedIncome, setSelectedIncome] = useState<
    IncomeSource | undefined
  >(undefined);

  // Calculations
  const totalMonthlyIncome = incomes.reduce((acc, curr) => {
    if (curr.frequency === "MONTHLY") return acc + curr.expectedAmount;
    return acc + curr.expectedAmount / 12;
  }, 0);

  const totalAnnualIncome = totalMonthlyIncome * 12;

  // Handlers
  const handleAdd = () => {
    setSelectedIncome(undefined);
    setIsModalOpen(true);
  };

  const handleEdit = (income: IncomeSource) => {
    setSelectedIncome(income);
    setIsModalOpen(true);
  };

  const handleCloseModal = () => {
    setIsModalOpen(false);
    setSelectedIncome(undefined);
  };

  return (
    <div className="space-y-8 pb-20 animate-in fade-in duration-500">
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-white">
            {t("income.title", "Gestioni Entrate")}
          </h1>
          <p className="text-slate-500 dark:text-slate-400">
            {t(
              "income.subtitle",
              "Monitora e gestisci le tue fonti di reddito ricorrenti."
            )}
          </p>
        </div>
        <Button
          onClick={handleAdd}
          variant="primary"
          icon={<Plus size={20} />}
          className="w-full md:w-auto shadow-lg shadow-emerald-500/20"
        >
          {t("income.add", "Aggiungi Entrata")}
        </Button>
      </div>

      {/* Stats Cards */}
      {incomes.length > 0 && (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {/* Monthly Stats */}
          <div className="bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
            <div className="relative z-10">
              <p className="text-emerald-100 text-xs font-bold uppercase tracking-wider mb-1">
                {t("income.monthly_total", "Totale Mensile Stimato")}
              </p>
              <h3 className="text-3xl font-bold font-mono">
                {formatCurrency(totalMonthlyIncome, i18n.language)}
              </h3>
            </div>
            <CalendarRange
              className="absolute right-4 bottom-4 text-emerald-400/30"
              size={64}
            />
          </div>

          {/* Annual Stats */}
          <div className="bg-slate-900 border border-slate-800 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
            <div className="relative z-10">
              <p className="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">
                {t("income.annual_total", "Totale Annuale Stimato")}
              </p>
              <h3 className="text-3xl font-bold font-mono text-emerald-400">
                {formatCurrency(totalAnnualIncome, i18n.language)}
              </h3>
            </div>
            <TrendingUp
              className="absolute right-4 bottom-4 text-slate-700/30"
              size={64}
            />
          </div>
        </div>
      )}

      {/* List */}
      <IncomeList incomes={incomes} onEdit={handleEdit} onAdd={handleAdd} />

      {/* Modal */}
      <IncomeModal
        isOpen={isModalOpen}
        onClose={handleCloseModal}
        incomeSource={selectedIncome}
      />
    </div>
  );
};

export default IncomePage;
