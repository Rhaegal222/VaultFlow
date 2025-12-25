import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Building2, Plus } from "lucide-react";
import { formatCurrency, normalizeToMonthly } from "@services/financeService";
import ActionButton from "../../../../core/ui/ActionButton";
import AssetCard from "./AssetCard";
import AssetCreateModal from "./AssetCreateModal";
import AssetEditModal from "./AssetEditModal";
import AssetTransactionModal from "./AssetTransactionModal";
import { useAssets } from "../../application/useAssets";
import { AssetAccount, AssetType, Transaction } from "../../domain/types"; // Fixed Transaction import
import { useFinance } from "@context/FinanceContext";
import { Button } from "@/core/ui";

// Helper for transaction type mapping if needed
// The Modal expects "DEPOSIT" | "WITHDRAW" | "SET"
type TransactionType = "DEPOSIT" | "WITHDRAW" | "SET";

const AssetsList = () => {
  const {
    assets,
    recordTransaction,
    updateRate,
    getAssetBalance,
    transactions,
  } = useAssets();
  const { t } = useTranslation();

  const [selectedAsset, setSelectedAsset] = useState<AssetAccount | null>(null);
  const [editingAsset, setEditingAsset] = useState<AssetAccount | null>(null);
  const [showTransactionModal, setShowTransactionModal] = useState(false);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showEditModal, setShowEditModal] = useState(false);

  // Handlers
  const handleAssetClick = (asset: AssetAccount) => {
    setSelectedAsset(asset);
    setShowTransactionModal(true);
  };

  const handleEditClick = (e: React.MouseEvent, asset: AssetAccount) => {
    e.stopPropagation();
    setEditingAsset(asset);
    setShowEditModal(true);
  };

  const handleCloseTransactionModal = () => {
    setShowTransactionModal(false);
    setSelectedAsset(null);
  };

  const onTransaction = (
    assetId: string,
    amount: number,
    type: TransactionType,
    description: string,
    date?: string,
    categoryId?: string
  ) => {
    recordTransaction(assetId, amount, type, description, date, categoryId);
  };

  // Note: AssetTransactionModal historically needs 'transactions' list for history.
  // useAssets provides 'transactions' in global scope.
  // We need to pass it or let the Modal fetch it?
  // The migrated modal doesn't use useFinance hook for transactions?
  // Let's check: AssetTransactionModal usually took 'transactions' as prop.
  // Yes, I need to pass transactions from useAssets to Modal.

  // Also AssetTransactionModal has 'currentBalance' prop.
  // I need to provide it.

  // Wait, I need to verify what props AssetTransactionModal expects now.
  // I updated imports, but didn't change props interface.
  // It expects `transactions`.

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div className="flex items-center gap-3">
          <div className="p-3 bg-emerald-500/10 rounded-xl">
            <Building2 className="text-emerald-500" size={24} />
          </div>
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">
              {t("assets.title")}
            </h2>
            <p className="text-slate-500 dark:text-slate-400 text-sm">
              {t("assets.subtitle")}
            </p>
          </div>
        </div>

        <ActionButton
          onClick={() => setShowCreateModal(true)}
          label={t("assets.add")}
          icon={<Plus size={18} />}
          color="emerald"
          size="sm"
        />
      </div>

      <div className="grid grid-cols-1 gap-4">
        {assets.map((asset) => (
          <AssetCard
            key={asset.id}
            asset={asset}
            onClick={handleAssetClick}
            onEdit={handleEditClick}
          />
        ))}
      </div>

      {/* Modals */}
      <AssetTransactionModal
        isOpen={showTransactionModal}
        onClose={handleCloseTransactionModal}
        asset={selectedAsset}
        currentBalance={selectedAsset ? getAssetBalance(selectedAsset.id) : 0}
        onTransaction={onTransaction}
        onRateChange={updateRate}
        transactions={[]} // No history needed for Asset Config view
        allowedOperations={["SET", "RATE"]}
      />

      <AssetCreateModal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
      />

      <AssetEditModal
        isOpen={showEditModal}
        onClose={() => setShowEditModal(false)}
        asset={editingAsset}
      />
    </div>
  );
};

export default AssetsList;
