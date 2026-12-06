"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Plus, TrendingUp, CalendarRange, RefreshCcw } from "lucide-react";
import { useIncome } from "../../application/useIncome";
import { Button, FeatureHeader } from "../../../../core/ui";
import { formatCurrency, PRIVACY_MASK } from "../../../../shared/utils";
import { IncomeSource } from "../../../../types";
import IncomeList from "../components/IncomeList";
import IncomeModal from "../components/IncomeModal";
import { it } from "../../locales/it";
import { en } from "../../locales/en";

import { usePrivacy } from "../../../../context/PrivacyContext";

const IncomePage: React.FC = () => {
  const { t, i18n } = useTranslation();
  const { isPrivacyMode } = usePrivacy();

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

  const {
    incomeSources,
    getTotalMonthlyIncome,
    getAnnualIncome,
    retroactiveIncomeSync,
  } = useIncome();
  const incomes = incomeSources;

  // Modal State
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [selectedIncome, setSelectedIncome] = useState<
    IncomeSource | undefined
  >(undefined);

  // Calculations using the hook's computed function
  const totalMonthlyIncome = getTotalMonthlyIncome();
  const totalAnnualIncome = getAnnualIncome();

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
      <FeatureHeader
        icon={<TrendingUp size={24} />}
        title={t("income.title", "Entrate")}
        subtitle={t(
          "income.subtitle",
          "Monitora e gestisci le tue fonti di reddito ricorrenti."
        )}
        color="emerald"
        actions={
          <>
            <Button
              onClick={retroactiveIncomeSync}
              variant="secondary"
              title={t("income.sync_title", "Sincronizza Storico")}
              icon={<RefreshCcw size={20} />}
            >
              {t("income.sync_button", "Sincronizza")}
            </Button>

            <Button
              onClick={handleAdd}
              variant="primary"
              className="ml-2"
              icon={<Plus size={20} />}
            >
              {t("income.add", "Aggiungi Entrata")}
            </Button>
          </>
        }
      />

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
                {isPrivacyMode
                  ? PRIVACY_MASK
                  : formatCurrency(totalMonthlyIncome, i18n.language)}
              </h3>
            </div>
            <CalendarRange
              className="absolute right-4 bottom-4 text-emerald-400/30"
              size={64}
            />
          </div>

          {/* Annual Stats */}
          <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-lg relative overflow-hidden">
            <div className="relative z-10">
              <p className="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">
                {t("income.annual_total", "Totale Annuale Stimato")}
              </p>
              <h3 className="text-3xl font-bold font-mono text-emerald-600 dark:text-emerald-400">
                {isPrivacyMode
                  ? PRIVACY_MASK
                  : formatCurrency(totalAnnualIncome, i18n.language)}
              </h3>
            </div>
            <TrendingUp
              className="absolute right-4 bottom-4 text-slate-200 dark:text-slate-700/30"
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
