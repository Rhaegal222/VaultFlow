import React, { useState } from "react";
import { useFinance } from "../context/FinanceContext";
import { PiggyBank, Plus } from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund } from "../types";
import FundEditModal from "../components/modals/FundEditModal";
import FundBentoCard from "../components/modules/finance/FundBentoCard";
import Button from "../components/ui/Button";

const Funds = () => {
  const {
    configuration,
    globalBalances,
    updateConfiguration,
    updateFinancials,
  } = useFinance();
  const { t } = useTranslation();

  // Modal State
  const [showModal, setShowModal] = useState(false);
  const [selectedFund, setSelectedFund] = useState<SinkingFund | null>(null);

  const funds = configuration.sinkingFunds || [];

  const handleOpenAddModal = () => {
    setSelectedFund(null);
    setShowModal(true);
  };

  const handleOpenEditModal = (fund: SinkingFund) => {
    setSelectedFund(fund);
    setShowModal(true);
  };

  const handleCloseModal = () => {
    setShowModal(false);
    setSelectedFund(null);
  };

  const handleSaveFund = (fund: SinkingFund) => {
    const existingIndex = funds.findIndex((f) => f.id === fund.id);

    let updatedFunds: SinkingFund[];
    if (existingIndex >= 0) {
      updatedFunds = funds.map((f) => (f.id === fund.id ? fund : f));
    } else {
      updatedFunds = [...funds, fund];
      updateFinancials({
        fundBalances: {
          ...globalBalances.funds,
          [fund.id]: fund.currentBalance || 0,
        },
      });
    }

    updateConfiguration({ sinkingFunds: updatedFunds });
  };

  const handleDeleteFund = (fundId: string) => {
    const updatedFunds = funds.filter((f) => f.id !== fundId);
    updateConfiguration({ sinkingFunds: updatedFunds });

    const { [fundId]: removed, ...remainingBalances } =
      globalBalances.funds || {};
    updateFinancials({ fundBalances: remainingBalances });
  };

  const handleAllocateFund = (
    fund: SinkingFund,
    amount: number,
    monthStr: string
  ) => {
    // Update Balance
    const currentBal = globalBalances.funds[fund.id] || 0;
    const newBalance = Math.round((currentBal + amount) * 100) / 100;
    updateFinancials({
      fundBalances: { ...globalBalances.funds, [fund.id]: newBalance },
    });

    // Update Fund Metadata (lastAllocated)
    const updatedFunds = funds.map((f) =>
      f.id === fund.id ? { ...f, lastAllocated: monthStr } : f
    );
    updateConfiguration({ sinkingFunds: updatedFunds });
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div className="flex items-center gap-3">
          <div className="p-3 bg-blue-500/10 rounded-xl">
            <PiggyBank className="text-blue-500" size={24} />
          </div>
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">
              {t("funds.title")}
            </h2>
            <p className="text-slate-500 dark:text-slate-400 text-sm">
              {t("funds.subtitle")}
            </p>
          </div>
        </div>
        <Button
          variant="primary"
          size="md"
          icon={<Plus size={16} />}
          onClick={handleOpenAddModal}
        >
          {t("funds.add_fund")}
        </Button>
      </div>

      {/* Bento Grid */}
      {funds.length > 0 ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          {funds.map((fund) => (
            <FundBentoCard
              key={fund.id}
              fund={fund}
              currentBalance={
                globalBalances.funds?.[fund.id] || fund.currentBalance || 0
              }
              onEdit={handleOpenEditModal}
              onAllocate={handleAllocateFund}
            />
          ))}
        </div>
      ) : (
        /* Empty State */
        <div className="text-center py-16 bg-slate-900 border border-dashed border-slate-700 rounded-2xl">
          <PiggyBank className="mx-auto mb-4 text-slate-700" size={56} />
          <p className="text-slate-400 mb-4">{t("funds.no_funds")}</p>
          <Button
            variant="ghost"
            icon={<Plus size={16} />}
            onClick={handleOpenAddModal}
          >
            {t("funds.add_fund")}
          </Button>
        </div>
      )}

      {/* Fund Edit Modal */}
      <FundEditModal
        isOpen={showModal}
        fund={selectedFund}
        onClose={handleCloseModal}
        onSave={handleSaveFund}
        onDelete={handleDeleteFund}
      />
    </div>
  );
};

export default Funds;
