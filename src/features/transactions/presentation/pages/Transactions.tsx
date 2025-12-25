import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Plus, Upload, Receipt } from "lucide-react";
import { useFinance } from "../../../../context/FinanceContext";
import { Button } from "../../../../core/ui";
import { Transaction } from "../../domain/types";
import TransactionList from "../components/TransactionList";
import ImportWizard from "../components/ImportWizard";
import { it } from "../../locales/it";
import { en } from "../../locales/en";
import AssetTransactionModal from "../../../assets/presentation/components/AssetTransactionModal";

const Transactions: React.FC = () => {
  const { t, i18n } = useTranslation();
  const {
    configuration,
    transactions: contextTransactions,
    dispatchTransactions,
    recordAssetTransaction,
    financials,
  } = useFinance();

  // Load locales
  if (!i18n.getResource("it", "translation", "transactions")) {
    i18n.addResourceBundle(
      "it",
      "translation",
      { transactions: it },
      true,
      true
    );
  }
  if (!i18n.getResource("en", "translation", "transactions")) {
    i18n.addResourceBundle(
      "en",
      "translation",
      { transactions: en },
      true,
      true
    );
  }

  const [isImportOpen, setIsImportOpen] = useState(false);
  const [selectedAssetId, setSelectedAssetId] = useState<string>(
    configuration.assets[0]?.id || ""
  );
  const [isAddModalOpen, setIsAddModalOpen] = useState(false);

  const selectedAsset = configuration.assets.find(
    (a) => a.id === selectedAssetId
  );

  // Handlers
  const handleImport = (newTransactions: Transaction[]) => {
    dispatchTransactions(selectedAssetId, newTransactions as any);
    setIsImportOpen(false);
  };

  const handleEdit = (transaction: Transaction) => {
    // TODO: Open edit modal
    console.log("Edit transaction:", transaction);
  };

  const handleAdd = () => {
    setIsAddModalOpen(true);
  };

  return (
    <div className="space-y-8 pb-20 animate-in fade-in duration-500">
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-white flex items-center gap-3">
            <Receipt className="text-blue-500" />
            {t("transactions.title", "Transazioni")}
          </h1>
          <p className="text-slate-500 dark:text-slate-400">
            {t("transactions.subtitle")}
          </p>
        </div>
        <div className="flex gap-3 w-full md:w-auto">
          <Button
            onClick={() => setIsImportOpen(true)}
            variant="secondary"
            icon={<Upload size={18} />}
            className="flex-1 md:flex-none"
          >
            {t("transactions.import_csv")}
          </Button>
          <Button
            onClick={handleAdd}
            variant="primary"
            icon={<Plus size={18} />}
            className="flex-1 md:flex-none shadow-lg shadow-blue-500/20"
          >
            {t("transactions.add_manual")}
          </Button>
        </div>
      </div>

      {/* Asset Selector (if multiple assets) */}
      {configuration.assets.length > 1 && (
        <div className="flex gap-2 overflow-x-auto pb-2">
          {configuration.assets.map((asset) => (
            <button
              key={asset.id}
              onClick={() => setSelectedAssetId(asset.id)}
              className={`px-4 py-2 text-sm font-medium rounded-lg whitespace-nowrap transition-colors ${
                selectedAssetId === asset.id
                  ? "bg-blue-500 text-white"
                  : "bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700"
              }`}
            >
              {asset.name}
            </button>
          ))}
        </div>
      )}

      {/* Transaction List */}
      <TransactionList
        transactions={
          (contextTransactions || []).filter(
            (tx) =>
              tx.fromAssetId === selectedAssetId ||
              tx.toAssetId === selectedAssetId ||
              (selectedAsset && tx.category === selectedAsset.name)
          ) as any
        }
        onEdit={handleEdit}
        onAdd={handleAdd}
        onImport={() => setIsImportOpen(true)}
      />

      {/* Import Wizard Modal */}
      <ImportWizard
        isOpen={isImportOpen}
        onClose={() => setIsImportOpen(false)}
        targetAssetId={selectedAssetId}
        onImport={handleImport}
      />

      {/* Manual Transaction Modal */}
      <AssetTransactionModal
        isOpen={isAddModalOpen}
        onClose={() => setIsAddModalOpen(false)}
        asset={
          configuration.assets.find((a) => a.id === selectedAssetId) || null
        }
        currentBalance={
          selectedAssetId ? financials.assetBalances?.[selectedAssetId] || 0 : 0
        }
        onTransaction={(
          assetId,
          amount,
          type,
          description,
          date,
          categoryId
        ) => {
          recordAssetTransaction(
            assetId,
            amount,
            type,
            description,
            undefined,
            date,
            categoryId
          );
        }}
        transactions={contextTransactions}
        allowedOperations={["DEPOSIT", "WITHDRAW"]}
      />
    </div>
  );
};

export default Transactions;
