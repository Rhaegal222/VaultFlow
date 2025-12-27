import React, { useState, useMemo } from "react";
import { useTranslation } from "react-i18next";
import {
  Plus,
  Upload,
  Receipt,
  SlidersHorizontal,
  Building2,
} from "lucide-react";
import { useFinance } from "../../../../context/FinanceContext";
import { Button, OffCanvas } from "../../../../core/ui";
import { Transaction } from "../../domain/types";
import TransactionList, { FilterType } from "../components/TransactionList";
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
  const [selectedAssetId, setSelectedAssetId] = useState<string>("");
  const [isAddModalOpen, setIsAddModalOpen] = useState(false);

  // New state lifted from TransactionList
  const [searchQuery, setSearchQuery] = useState("");
  const [filterType, setFilterType] = useState<FilterType>("ALL");
  const [offCanvasOpen, setOffCanvasOpen] = useState(false);

  const selectedAsset = configuration.assets.find(
    (a) => a.id === selectedAssetId
  );

  // Handlers
  const handleImport = (newTransactions: Transaction[]) => {
    dispatchTransactions(
      selectedAssetId || configuration.assets[0]?.id,
      newTransactions as any
    );
    setIsImportOpen(false);
  };

  const handleEdit = (transaction: Transaction) => {
    // TODO: Open edit modal
    console.log("Edit transaction:", transaction);
  };

  const handleAdd = () => {
    setIsAddModalOpen(true);
  };

  // Filter transactions (Asset + Search + Type)
  const filteredTransactions = useMemo(() => {
    let result = contextTransactions || [];

    // Filter by Asset (if selected)
    if (selectedAssetId) {
      result = result.filter(
        (tx) =>
          tx.fromAssetId === selectedAssetId ||
          tx.toAssetId === selectedAssetId ||
          (selectedAsset && tx.category === selectedAsset.name)
      );
    }

    // Filter by type
    if (filterType !== "ALL") {
      result = result.filter((tx) => tx.type === filterType);
    }

    // ... rest of filtering

    // Filter by search query
    if (searchQuery.trim()) {
      const query = searchQuery.toLowerCase();
      result = result.filter(
        (tx) =>
          tx.description.toLowerCase().includes(query) ||
          tx.categoryId?.toLowerCase().includes(query)
      );
    }

    // Sort by date (newest first)
    result.sort(
      (a, b) => new Date(b.date).getTime() - new Date(a.date).getTime()
    );

    return result;
  }, [
    contextTransactions,
    selectedAssetId,
    selectedAsset,
    filterType,
    searchQuery,
  ]);

  // Calculate stats based on filtered transactions
  const stats = useMemo(() => {
    const income = filteredTransactions
      .filter((tx) => tx.type === "INCOME")
      .reduce((sum, tx) => sum + tx.amount, 0);

    const expense = filteredTransactions
      .filter((tx) => tx.type === "EXPENSE")
      .reduce((sum, tx) => sum + tx.amount, 0);

    return { income, expense, balance: income - expense };
  }, [filteredTransactions]);

  return (
    <div className="space-y-6 pb-20 animate-in fade-in duration-500 overflow-x-hidden h-full flex flex-col">
      {/* Header with Title and Actions */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 flex-shrink-0">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-white flex items-center gap-3">
            <Receipt className="text-blue-500" />
            {t("transactions.title", "Transazioni")}
          </h1>
          <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">
            {selectedAsset?.name || t("transactions.subtitle")}
          </p>
        </div>

        <div className="flex gap-2 w-full md:w-auto">
          {/* OffCanvas Trigger */}
          <Button
            onClick={() => setOffCanvasOpen(true)}
            variant="secondary"
            icon={<SlidersHorizontal size={18} />}
            className="flex-1 md:flex-none"
          >
            {t("common.filters", "Opzioni")}
          </Button>

          <Button
            onClick={() => setIsImportOpen(true)}
            variant="secondary"
            icon={<Upload size={18} />}
            className="flex-1 md:flex-none hidden md:flex"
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

      {/* Main Content Area - Full Height List */}
      <div className="flex-1 min-h-0">
        <TransactionList
          transactions={filteredTransactions as any}
          onEdit={handleEdit}
          onAdd={handleAdd}
          onImport={() => setIsImportOpen(true)}
          searchQuery={searchQuery}
          onSearchChange={setSearchQuery}
          filterType={filterType}
          onFilterChange={setFilterType}
        />
      </div>

      {/* OffCanvas Panel */}
      <OffCanvas
        isOpen={offCanvasOpen}
        onClose={() => setOffCanvasOpen(false)}
        title={t("transactions.options", "Opzioni Transazioni")}
        position="right"
      >
        <div className="space-y-8">
          {/* 1. Asset Selector */}
          <div className="space-y-3">
            <h4 className="text-xs font-bold uppercase text-slate-400 tracking-wider flex items-center gap-2">
              <Building2 size={14} />
              {t("sidebar.assets_accounts", "Conti & Asset")}
            </h4>
            <div className="grid grid-cols-1 gap-2">
              {/* Option: All Assets */}
              <button
                onClick={() => setSelectedAssetId("")}
                className={`flex items-center justify-between px-4 py-3 rounded-xl text-sm font-medium transition-all ${
                  selectedAssetId === ""
                    ? "bg-blue-500 text-white shadow-lg shadow-blue-500/20"
                    : "bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700"
                }`}
              >
                <span>{t("transactions.all_assets", "Tutti i conti")}</span>
                {selectedAssetId === "" && (
                  <div className="w-2 h-2 bg-white rounded-full"></div>
                )}
              </button>

              {configuration.assets.map((asset) => (
                <button
                  key={asset.id}
                  onClick={() => {
                    setSelectedAssetId(asset.id);
                  }}
                  className={`flex items-center justify-between px-4 py-3 rounded-xl text-sm font-medium transition-all ${
                    selectedAssetId === asset.id
                      ? "bg-blue-500 text-white shadow-lg shadow-blue-500/20"
                      : "bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700"
                  }`}
                >
                  <span>{asset.name}</span>
                  {selectedAssetId === asset.id && (
                    <div className="w-2 h-2 bg-white rounded-full"></div>
                  )}
                </button>
              ))}
            </div>
          </div>

          <div className="h-px bg-slate-200 dark:bg-slate-800"></div>

          {/* 2. Stats Summary */}
          <div className="space-y-4">
            <h4 className="text-xs font-bold uppercase text-slate-400 tracking-wider">
              {t("analytics.overview", "Riepilogo")}
            </h4>

            {/* Balance */}
            <div className="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl border border-slate-200 dark:border-slate-700">
              <p className="text-xs text-slate-500 mb-1">
                {t("transactions.stats.balance")}
              </p>
              <p
                className={`text-2xl font-mono font-bold ${
                  stats.balance >= 0 ? "text-emerald-500" : "text-rose-500"
                }`}
              >
                {stats.balance >= 0 ? "+" : ""}€{stats.balance.toFixed(2)}
              </p>
            </div>

            <div className="grid grid-cols-2 gap-3">
              {/* Income */}
              <div className="bg-emerald-50 dark:bg-emerald-900/10 p-3 rounded-xl border border-emerald-100 dark:border-emerald-900/30">
                <p className="text-[10px] uppercase font-bold text-emerald-600 mb-1">
                  {t("transactions.stats.total_income")}
                </p>
                <p className="text-lg font-mono font-bold text-emerald-600 dark:text-emerald-500">
                  +€{stats.income.toFixed(2)}
                </p>
              </div>

              {/* Expense */}
              <div className="bg-rose-50 dark:bg-rose-900/10 p-3 rounded-xl border border-rose-100 dark:border-rose-900/30">
                <p className="text-[10px] uppercase font-bold text-rose-600 mb-1">
                  {t("transactions.stats.total_expense")}
                </p>
                <p className="text-lg font-mono font-bold text-rose-600 dark:text-rose-500">
                  -€{stats.expense.toFixed(2)}
                </p>
              </div>
            </div>
          </div>

          <div className="h-px bg-slate-200 dark:bg-slate-800"></div>

          {/* Import Button (Mobile/Extra) */}
          <div className="md:hidden">
            <Button
              onClick={() => {
                setOffCanvasOpen(false);
                setIsImportOpen(true);
              }}
              variant="secondary"
              icon={<Upload size={18} />}
              className="w-full justify-center"
            >
              {t("transactions.import_csv")}
            </Button>
          </div>
        </div>
      </OffCanvas>

      {/* Import Wizard Modal */}
      <ImportWizard
        isOpen={isImportOpen}
        onClose={() => setIsImportOpen(false)}
        targetAssetId={selectedAssetId}
        onImport={handleImport}
        // @ts-ignore - Context transactions use a broader type definition than the strict domain type
        existingTransactions={contextTransactions}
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
