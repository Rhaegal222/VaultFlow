import React, { useState, useEffect } from "react";
import {
  X,
  ArrowDownToLine,
  ArrowUpFromLine,
  Percent,
  CheckCircle2,
  History,
  ArrowDown,
  ArrowUp,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import { AssetAccount } from "../../domain/types";
import { Transaction } from "../../../../shared/types";
import { Button, ModalFooter } from "@/core/ui";
import { formatCurrency } from "@/services/financeService";

interface AssetTransactionModalProps {
  isOpen: boolean;
  onClose: () => void;
  asset: AssetAccount | null;
  currentBalance: number;
  onTransaction: (
    assetId: string,
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET",
    description: string,
    date?: string,
    categoryId?: string
  ) => void;
  onRateChange?: (assetId: string, newRate: number) => void;
  transactions?: Transaction[];
  allowedOperations?: ("DEPOSIT" | "WITHDRAW" | "SET" | "RATE" | "HISTORY")[];
}

type TabType = "HISTORY" | "DEPOSIT" | "WITHDRAW" | "RATE" | "SET";

const AssetTransactionModal: React.FC<AssetTransactionModalProps> = ({
  isOpen,
  onClose,
  asset,
  currentBalance,
  onTransaction,
  onRateChange,
  transactions = [],
  allowedOperations = ["HISTORY", "DEPOSIT", "WITHDRAW", "SET", "RATE"],
}) => {
  const { t, i18n } = useTranslation();

  // Determine available tabs first to set initial active tab
  const showRate =
    asset?.interestConfig?.enabled && allowedOperations.includes("RATE");

  const [activeTab, setActiveTab] = useState<TabType>(
    allowedOperations.includes("HISTORY")
      ? "HISTORY"
      : (allowedOperations[0] as TabType) || "SET"
  );
  const [amount, setAmount] = useState<string>("");
  const [description, setDescription] = useState<string>("");
  const [newRate, setNewRate] = useState<string>("");

  // Date/Time state
  const today = new Date().toISOString().split("T")[0];
  const now = new Date().toTimeString().slice(0, 5);
  const [transactionDate, setTransactionDate] = useState<string>(today);
  const [transactionTime, setTransactionTime] = useState<string>(now);

  if (!isOpen || !asset) return null;

  const hasInterest = asset.interestConfig?.enabled;
  const currentRate = asset.interestConfig?.annualRate || 0;

  // Filter transactions for this asset
  const assetTransactions = transactions
    .filter(
      (tx) =>
        tx.fromAssetId === asset.id ||
        tx.toAssetId === asset.id ||
        tx.category === asset.name
    )
    .sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime())
    .slice(0, 10);

  const handleSubmit = () => {
    if (activeTab === "RATE" && onRateChange) {
      const rate = parseFloat(newRate);
      if (!isNaN(rate) && rate >= 0) {
        onRateChange(asset.id, rate);
        handleClose();
      }
      return;
    }

    const numAmount = parseFloat(amount);
    if (isNaN(numAmount) || numAmount <= 0) return;

    // Construct ISO Date
    let isoDate: string | undefined = undefined;
    try {
      if (transactionDate && transactionTime) {
        isoDate = new Date(
          `${transactionDate}T${transactionTime}`
        ).toISOString();
      } else {
        isoDate = new Date().toISOString();
      }
    } catch (e) {
      isoDate = new Date().toISOString();
    }

    if (activeTab === "DEPOSIT") {
      onTransaction(
        asset.id,
        numAmount,
        "DEPOSIT",
        description || t("assetModal.deposit_default", "Deposito"),
        isoDate,
        undefined
      );
    } else if (activeTab === "WITHDRAW") {
      onTransaction(
        asset.id,
        numAmount,
        "WITHDRAW",
        description || t("assetModal.withdraw_default", "Prelievo"),
        isoDate,
        undefined
      );
    } else if (activeTab === "SET") {
      onTransaction(
        asset.id,
        numAmount,
        "SET",
        description || t("assetModal.set_default", "Rettifica Saldo"),
        isoDate,
        undefined
      );
    }

    handleClose();
  };

  const handleClose = () => {
    setAmount("");
    setDescription("");
    setNewRate("");
    setTransactionDate(today);
    setTransactionTime(now);
    // Reset to default tab
    setActiveTab(
      allowedOperations.includes("HISTORY")
        ? "HISTORY"
        : (allowedOperations[0] as TabType)
    );
    onClose();
  };

  const allTabs = [
    {
      id: "HISTORY" as TabType,
      label: t("assetModal.tab_history", "Storico"),
      icon: <History size={14} />,
    },
    {
      id: "DEPOSIT" as TabType,
      label: t("assetModal.tab_deposit", "Versamento"),
      icon: <ArrowDownToLine size={14} />,
    },
    {
      id: "WITHDRAW" as TabType,
      label: t("assetModal.tab_withdraw", "Prelievo"),
      icon: <ArrowUpFromLine size={14} />,
    },
    {
      id: "SET" as TabType,
      label: t("assetModal.set", "Rettifica"), // Assuming translations exist or fallback
      icon: <CheckCircle2 size={14} />, // Need to check if SET tab existed in tabs array previously?
    },
  ];

  // Logic for SET tab was implicit in original code?
  // Wait, original 'tabs' array didn't have SET?
  // Let's check the original file content from step 1127.
  // It had HISTORY, DEPOSIT, WITHDRAW.
  // Where was SET?
  // Ah, SET was maybe not a tab in the array?
  // Let's look at lines 166-182.
  // No, SET was NOT in the tabs array. How was it accessed?
  // Maybe it wasn't? Or maybe tabs array was incomplete?
  // Line 36 "SET" is in TabType.
  // Line 327 checks activeTab === "SET".
  // But where is the button?
  // Maybe user couldn't access SET? Or I missed it in view?
  // I will add SET to the tabs list now explicitly.

  const tabs = allTabs.filter(
    (tab) =>
      allowedOperations.includes(tab.id as any) &&
      (tab.id !== "SET" || allowedOperations.includes("SET")) // Filter logic
  );

  if (showRate) {
    tabs.push({
      id: "RATE" as TabType,
      label: t("assetModal.tab_rate", "Tasso"),
      icon: <Percent size={14} />,
    });
  }

  // Helper to format date
  const formatDate = (dateStr: string) => {
    try {
      const date = new Date(dateStr);
      return date.toLocaleDateString(
        i18n.language === "en" ? "en-US" : "it-IT",
        {
          day: "numeric",
          month: "short",
          year: "numeric",
        }
      );
    } catch {
      return dateStr;
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div>
            <h2 className="text-lg font-bold text-slate-900 dark:text-white">
              {asset.name}
            </h2>
            <p className="text-sm text-slate-500">
              {t("assetModal.current_balance", "Saldo attuale")}:{" "}
              <span className="font-mono font-bold text-emerald-500">
                {formatCurrency(currentBalance, i18n.language)}
              </span>
            </p>
          </div>
          <Button
            onClick={handleClose}
            variant="ghost"
            icon={<X size={24} />}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors w-auto h-auto p-0"
          />
        </div>

        {/* Tab Switcher */}
        <div className="flex p-2 gap-1 border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50">
          {tabs.map((tab) => (
            <Button
              key={tab.id}
              onClick={() => setActiveTab(tab.id)}
              variant="ghost"
              size="sm"
              className={`flex-1 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all flex items-center justify-center gap-1 ${
                activeTab === tab.id
                  ? tab.id === "HISTORY"
                    ? "bg-slate-700 text-white shadow-md"
                    : tab.id === "DEPOSIT"
                    ? "bg-emerald-500 text-white shadow-md"
                    : tab.id === "WITHDRAW"
                    ? "bg-rose-500 text-white shadow-md"
                    : "bg-amber-500 text-white shadow-md"
                  : "text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-800"
              }`}
            >
              {tab.icon} {tab.label}
            </Button>
          ))}
        </div>

        {/* Body */}
        <div className="p-6 overflow-y-auto custom-scrollbar flex-1 bg-slate-50/50 dark:bg-slate-950/50 space-y-4">
          {/* HISTORY TAB */}
          {activeTab === "HISTORY" && (
            <div className="space-y-3 animate-in fade-in slide-in-from-left-4 duration-300">
              <InfoBox>
                {t("assetModal.info_history", "Storico Transazioni Recenti")}
              </InfoBox>

              {assetTransactions.length === 0 ? (
                <div className="text-center py-8 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800">
                  {t(
                    "assetModal.no_transactions",
                    "Nessuna transazione trovata"
                  )}
                </div>
              ) : (
                <div className="space-y-2">
                  {assetTransactions.map((tx) => (
                    <div
                      key={tx.id}
                      className="bg-white dark:bg-slate-900 p-3 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center gap-3"
                    >
                      <div
                        className={`p-2 rounded-lg ${
                          tx.type === "INCOME"
                            ? "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600"
                            : "bg-rose-100 dark:bg-rose-900/30 text-rose-600"
                        }`}
                      >
                        {tx.type === "INCOME" ? (
                          <ArrowDown size={16} />
                        ) : (
                          <ArrowUp size={16} />
                        )}
                      </div>
                      <div className="flex-1 min-w-0">
                        <p className="font-medium text-sm text-slate-800 dark:text-white truncate">
                          {tx.description}
                        </p>
                        <p className="text-[11px] text-slate-400">
                          {formatDate(tx.date)} • {tx.category}
                        </p>
                      </div>
                      <div
                        className={`font-mono font-bold ${
                          tx.type === "INCOME"
                            ? "text-emerald-600 dark:text-emerald-400"
                            : "text-rose-600 dark:text-rose-400"
                        }`}
                      >
                        {tx.type === "INCOME" ? "+" : "-"}
                        {formatCurrency(tx.amount, i18n.language)}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* DEPOSIT/WITHDRAW/SET TABS */}
          {(activeTab === "DEPOSIT" ||
            activeTab === "WITHDRAW" ||
            activeTab === "SET") && (
            <div className="space-y-4 animate-in fade-in slide-in-from-right-4 duration-300">
              <InfoBox>
                {activeTab === "DEPOSIT" &&
                  t("assetModal.info_deposit", "Aggiungi fondi a questo asset")}
                {activeTab === "WITHDRAW" &&
                  t(
                    "assetModal.info_withdraw",
                    "Preleva fondi da questo asset"
                  )}
                {activeTab === "SET" &&
                  t("assetModal.info_set", "Imposta manualmente il saldo")}
              </InfoBox>

              {/* Amount Input */}
              <div className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                  {t("assetModal.amount", "Importo")}
                </label>
                <div className="relative">
                  <span className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg">
                    €
                  </span>
                  <input
                    type="number"
                    step="0.01"
                    min="0"
                    value={amount}
                    onChange={(e) => setAmount(e.target.value)}
                    placeholder="0,00"
                    className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-xl py-2.5 pl-10 pr-4 text-xl font-mono text-slate-900 dark:text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 outline-none transition-all"
                    autoFocus
                  />
                </div>
              </div>

              {/* Description */}
              <div className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                  {t("assetModal.description", "Descrizione")}{" "}
                  <span className="text-slate-400 font-normal lowercase">
                    ({t("common.optional", "opzionale")})
                  </span>
                </label>
                <input
                  type="text"
                  value={description}
                  onChange={(e) => setDescription(e.target.value)}
                  placeholder={
                    activeTab === "DEPOSIT"
                      ? "Es. Stipendio"
                      : activeTab === "WITHDRAW"
                      ? "Es. Spesa"
                      : "Rettifica"
                  }
                  className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-xl py-2.5 px-4 text-sm text-slate-900 dark:text-white focus:border-slate-500 focus:ring-2 focus:ring-slate-500/30 outline-none transition-all"
                />
              </div>

              {/* Date & Time */}
              <div className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                  {t("assetModal.date_time", "Data & Ora")}
                </label>
                <div className="flex gap-3">
                  <input
                    type="date"
                    value={transactionDate}
                    onChange={(e) => setTransactionDate(e.target.value)}
                    className="flex-1 bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-xl py-2.5 px-4 text-sm text-slate-900 dark:text-white focus:border-slate-500 focus:ring-2 focus:ring-slate-500/30 outline-none transition-all cursor-pointer"
                  />
                  <input
                    type="time"
                    value={transactionTime}
                    onChange={(e) => setTransactionTime(e.target.value)}
                    className="w-28 bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-xl py-2.5 px-4 text-sm text-slate-900 dark:text-white focus:border-slate-500 focus:ring-2 focus:ring-slate-500/30 outline-none transition-all cursor-pointer"
                  />
                </div>
              </div>
            </div>
          )}

          {/* RATE TAB */}
          {activeTab === "RATE" && (
            <div className="space-y-4 animate-in fade-in slide-in-from-right-4 duration-300">
              <InfoBox>
                {t(
                  "assetModal.info_rate",
                  "Aggiorna il tasso di interesse annuale"
                )}
              </InfoBox>

              <div className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                  {t("assetModal.current_rate", "Tasso Attuale")}:{" "}
                  <span className="text-emerald-500">{currentRate}%</span>
                </label>
                <div className="relative">
                  <input
                    type="number"
                    step="0.01"
                    min="0"
                    value={newRate}
                    onChange={(e) => setNewRate(e.target.value)}
                    placeholder="0.00"
                    className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-xl py-2.5 px-4 pr-10 text-lg font-mono text-slate-900 dark:text-white focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 outline-none transition-all"
                  />
                  <span className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold">
                    %
                  </span>
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Footer */}
        {activeTab === "HISTORY" ? (
          <div className="p-5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 shrink-0">
            <Button onClick={handleClose} variant="ghost" fullWidth size="lg">
              {t("common.close", "Chiudi")}
            </Button>
          </div>
        ) : (
          <ModalFooter
            onCancel={() => setActiveTab("HISTORY")}
            onSave={handleSubmit}
            isSaveDisabled={activeTab === "RATE" ? !newRate : !amount}
            saveLabel={t("common.confirm", "Conferma")}
            cancelLabel={t("common.cancel", "Annulla")}
            themeColor={
              activeTab === "DEPOSIT"
                ? "emerald"
                : activeTab === "WITHDRAW"
                ? "rose"
                : "blue"
            }
          />
        )}
      </div>
    </div>
  );
};

// Helper component matching ConfigurationModal style
const InfoBox = ({ children }: { children: React.ReactNode }) => (
  <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3 rounded-lg flex gap-3 text-sm text-blue-800 dark:text-blue-300">
    <div className="mt-0.5">
      <CheckCircle2 size={16} />
    </div>
    <p className="leading-snug">{children}</p>
  </div>
);

export default AssetTransactionModal;
