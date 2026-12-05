"use client";

import React, { useState } from "react";
import { useFunds } from "../../application/useFunds";
import { PiggyBank, Plus } from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund } from "../../domain/types";
import FundEditModal from "../components/FundEditModal";
import FundBentoCard from "../components/FundBentoCard";
import GoalsSection from "../components/goals/GoalsSection";
import Button from "@/core/ui/Button";
import { FeatureHeader } from "@/core/ui";

const Funds = () => {
  const { funds, getFundBalance, saveFund, deleteFund } = useFunds();
  const { t } = useTranslation();

  // Modal State
  const [showModal, setShowModal] = useState(false);
  const [selectedFund, setSelectedFund] = useState<SinkingFund | null>(null);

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

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header */}
      <FeatureHeader
        icon={<PiggyBank size={24} />}
        title={t("funds.title")}
        subtitle={t("funds.subtitle")}
        color="rose"
        actions={
          <Button
            variant="primary"
            size="md"
            icon={<Plus size={16} />}
            onClick={handleOpenAddModal}
          >
            {t("funds.add_fund")}
          </Button>
        }
      />

      {/* Bento Grid */}
      {funds.length > 0 ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          {funds.map((fund) => (
            <FundBentoCard
              key={fund.id}
              fund={fund}
              currentBalance={getFundBalance(fund.id)}
              onEdit={handleOpenEditModal}
            />
          ))}
        </div>
      ) : (
        /* Empty State */
        <div className="text-center py-16 bg-white dark:bg-slate-900 border border-dashed border-slate-200 dark:border-slate-700 rounded-2xl">
          <PiggyBank
            className="mx-auto mb-4 text-slate-300 dark:text-slate-700"
            size={56}
          />
          <p className="text-slate-500 dark:text-slate-400 mb-4">
            {t("funds.no_funds")}
          </p>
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
        onSave={saveFund}
        onDelete={deleteFund}
      />

      {/* Financial Goals: reusable goal + scenario comparison */}
      <GoalsSection />
    </div>
  );
};

export default Funds;
