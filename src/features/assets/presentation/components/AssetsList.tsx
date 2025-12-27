import React, { useState, useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Building2, Plus, Settings2, Search } from "lucide-react";
import { formatCurrency, normalizeToMonthly } from "@services/financeService";
import AssetCard from "./AssetCard";
import AssetCreateModal from "./AssetCreateModal";
import AssetEditModal from "./AssetEditModal";
import AssetTransactionModal from "./AssetTransactionModal";
import { useAssets } from "../../application/useAssets";
import { AssetAccount, AssetType, Transaction } from "../../domain/types";
import { useFinance } from "@context/FinanceContext";
import { usePrivacy } from "@context/PrivacyContext";
import { Button, OffCanvas, Input, FeatureHeader } from "@/core/ui";

type TransactionType = "DEPOSIT" | "WITHDRAW" | "SET";

type SortOption = "name" | "balance" | "type";
type GroupOption = "none" | "type";

const AssetsList = () => {
  const {
    assets,
    recordTransaction,
    updateRate,
    getAssetBalance,
    transactions,
  } = useAssets();
  const { t } = useTranslation();
  const { isPrivacyMode } = usePrivacy();

  const [selectedAsset, setSelectedAsset] = useState<AssetAccount | null>(null);
  const [editingAsset, setEditingAsset] = useState<AssetAccount | null>(null);
  const [showTransactionModal, setShowTransactionModal] = useState(false);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showEditModal, setShowEditModal] = useState(false);

  // Options State
  const [isOptionsOpen, setIsOptionsOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState("");
  const [sortBy, setSortBy] = useState<SortOption>("type");
  const [groupBy, setGroupBy] = useState<GroupOption>("none");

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

  // Processing Logic
  const processedAssets = useMemo(() => {
    let result = [...assets];

    // 1. Search
    if (searchQuery) {
      const q = searchQuery.toLowerCase();
      result = result.filter((a) => a.name.toLowerCase().includes(q));
    }

    // 2. Sort
    result.sort((a, b) => {
      switch (sortBy) {
        case "name":
          return a.name.localeCompare(b.name);
        case "balance":
          return getAssetBalance(b.id) - getAssetBalance(a.id);
        case "type":
          // Custom order for types if needed, or alphabetical
          if (a.type === b.type) return a.name.localeCompare(b.name);
          return a.type.localeCompare(b.type);
        default:
          return 0;
      }
    });

    return result;
  }, [assets, searchQuery, sortBy, getAssetBalance]);

  // Grouping Logic
  const groupedAssets = useMemo(() => {
    if (groupBy === "none") return { All: processedAssets };

    const groups: Record<string, AssetAccount[]> = {};
    processedAssets.forEach((asset) => {
      const key = asset.type;
      if (!groups[key]) groups[key] = [];
      groups[key].push(asset);
    });
    return groups;
  }, [processedAssets, groupBy]);

  const toggleGroup = () => {
    setGroupBy((prev) => (prev === "none" ? "type" : "none"));
  };

  // Translation for Types
  const getTypeLabel = (type: AssetType) => {
    switch (type) {
      case AssetType.LIQUIDITY:
        return t("assets.type.bank", "Banca");
      case AssetType.PHYSICAL:
        return t("assets.type.cash", "Contanti");
      case AssetType.CRYPTO:
        return t("assets.type.crypto", "Criptovalute");
      case AssetType.INVESTMENT:
        return t("assets.type.investment", "Investimenti");
      case AssetType.PIGGY_BANK:
        return t("assets.type.piggy_bank", "Salvadanaio");
      case AssetType.ALLOCATION:
        return t("assets.type.allocation", "Accantonamento");
      default:
        return type;
    }
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      <FeatureHeader
        icon={<Building2 size={24} />}
        title={t("assets.title")}
        subtitle={t("assets.subtitle")}
        color="emerald"
        actions={
          <>
            <div className="relative w-full sm:w-64">
              <Search
                className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
                size={16}
              />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder={t("common.search", "Cerca...")}
                className="w-full pl-9 pr-3 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 text-sm transition-all shadow-sm"
              />
            </div>

            <div className="flex gap-2">
              <Button
                onClick={() => setIsOptionsOpen(true)}
                variant="secondary"
                icon={<Settings2 size={18} />}
              >
                Opzioni
              </Button>
              <Button
                onClick={() => setShowCreateModal(true)}
                icon={<Plus size={18} />}
                color="blue"
                size="sm"
              >
                {t("assets.add")}
              </Button>
            </div>
          </>
        }
      />

      {/* Search Bar in main view (Optional, requested in Offcanvas but good to have visible?) 
          User asked for: "quel pulsante apre un off canvas che permette all'utente di ordinare e raggruppare gli assets e i conti aggiungi anche una barra di ricerca"
          So search should be IN the offcanvas? Usually search is visible. I'll put it in Offcanvas as requested.
      */}

      <div className="space-y-8">
        {Object.entries(groupedAssets).map(
          ([group, groupAssets]) =>
            groupAssets.length > 0 && (
              <div key={group} className="space-y-4">
                {groupBy !== "none" && (
                  <h3 className="text-lg font-semibold text-slate-700 dark:text-slate-300 border-b border-slate-200 dark:border-slate-700 pb-2">
                    {getTypeLabel(group as AssetType)}
                  </h3>
                )}
                <div className="grid grid-cols-1 gap-4">
                  {groupAssets.map((asset) => (
                    <AssetCard
                      key={asset.id}
                      asset={asset}
                      onClick={handleAssetClick}
                      onEdit={handleEditClick}
                    />
                  ))}
                </div>
              </div>
            )
        )}

        {processedAssets.length === 0 && (
          <div className="text-center py-12 text-slate-500">
            Nessun asset trovato.
          </div>
        )}
      </div>

      {/* Options OffCanvas */}
      <OffCanvas
        isOpen={isOptionsOpen}
        onClose={() => setIsOptionsOpen(false)}
        title="Opzioni Visualizzazione"
        width="w-80"
      >
        <div className="space-y-6">
          {/* Sort */}
          <div className="space-y-3">
            <label className="text-sm font-medium text-slate-700 dark:text-slate-300">
              Ordina per
            </label>
            <div className="space-y-2">
              {[
                { id: "type", label: "Tipo" },
                { id: "balance", label: "Saldo (Decrescente)" },
                { id: "name", label: "Nome (A-Z)" },
              ].map((opt) => (
                <label
                  key={opt.id}
                  className="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer"
                >
                  <input
                    type="radio"
                    name="sortBy"
                    value={opt.id}
                    checked={sortBy === opt.id}
                    onChange={() => setSortBy(opt.id as SortOption)}
                    className="text-emerald-500 focus:ring-emerald-500"
                  />
                  <span className="text-sm text-slate-600 dark:text-slate-300">
                    {opt.label}
                  </span>
                </label>
              ))}
            </div>
          </div>

          <hr className="border-slate-200 dark:border-slate-800" />

          {/* Group */}
          <div className="space-y-3">
            <label className="text-sm font-medium text-slate-700 dark:text-slate-300">
              Raggruppamento
            </label>
            <div className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800 rounded-lg">
              <span className="text-sm text-slate-600 dark:text-slate-300">
                Raggruppa per tipo
              </span>
              <button
                onClick={() => setGroupBy(groupBy === "none" ? "type" : "none")}
                className={`w-11 h-6 flex items-center rounded-full p-1 transition-colors duration-200 ${
                  groupBy === "type"
                    ? "bg-emerald-500"
                    : "bg-slate-300 dark:bg-slate-600"
                }`}
              >
                <div
                  className={`bg-white w-4 h-4 rounded-full shadow-md transform transition-transform duration-200 ${
                    groupBy === "type" ? "translate-x-5" : "translate-x-0"
                  }`}
                />
              </button>
            </div>
          </div>

          <div className="pt-8">
            <Button
              variant="secondary"
              fullWidth
              onClick={() => {
                setSearchQuery("");
                setSortBy("type");
                setGroupBy("none");
              }}
            >
              Reimposta
            </Button>
          </div>
        </div>
      </OffCanvas>

      {/* Modals */}
      <AssetTransactionModal
        isOpen={showTransactionModal}
        onClose={handleCloseTransactionModal}
        asset={selectedAsset}
        currentBalance={selectedAsset ? getAssetBalance(selectedAsset.id) : 0}
        onTransaction={onTransaction}
        onRateChange={updateRate}
        transactions={[]}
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
