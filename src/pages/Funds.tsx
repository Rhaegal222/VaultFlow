import React, { useState } from "react";
import { useFunds } from "../features/funds/application/useFunds";
import { PiggyBank, Plus } from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund } from "../features/funds/domain/types";
import FundEditModal from "../features/funds/presentation/components/FundEditModal";
import FundBentoCard from "../features/funds/presentation/components/FundBentoCard";
import Button from "../core/ui/Button";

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
              currentBalance={getFundBalance(fund.id)}
              onEdit={handleOpenEditModal}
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
        onSave={saveFund}
        onDelete={deleteFund}
      />
    </div>
  );
};

export default Funds;
