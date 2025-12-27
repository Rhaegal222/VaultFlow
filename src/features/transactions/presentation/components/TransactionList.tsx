import React, { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Search, Plus, Upload, Trash2, Edit } from "lucide-react";
import { Transaction, TransactionType } from "../../domain/types";
import TransactionCard from "./TransactionCard";
import { Button, EmptyState } from "../../../../core/ui";
import ContextMenu, { ContextMenuItem } from "../../../../core/ui/ContextMenu";
import { useFinance } from "../../../../context/FinanceContext";

export type FilterType = "ALL" | TransactionType;

interface TransactionListProps {
  transactions: Transaction[]; // Already filtered
  onEdit: (transaction: Transaction) => void;
  onAdd: () => void;
  onImport: () => void;
  searchQuery: string;
  onSearchChange: (query: string) => void;
  filterType: FilterType;
  onFilterChange: (type: FilterType) => void;
}

const TransactionList: React.FC<TransactionListProps> = ({
  transactions,
  onEdit,
  onAdd,
  onImport,
  searchQuery,
  onSearchChange,
  filterType,
  onFilterChange,
}) => {
  const { t } = useTranslation();
  const { deleteTransaction } = useFinance();

  // Context Menu State
  const [contextMenu, setContextMenu] = React.useState<{
    isOpen: boolean;
    position: { x: number; y: number };
    transactionId: string;
  }>({
    isOpen: false,
    position: { x: 0, y: 0 },
    transactionId: "",
  });

  const handleTransactionClick = (e: React.MouseEvent, tx: Transaction) => {
    e.preventDefault();

    // Disable interaction for imported transactions as per user request
    if (tx.importSource && tx.importSource !== "MANUAL") {
      return;
    }

    setContextMenu({
      isOpen: true,
      position: { x: e.clientX, y: e.clientY },
      transactionId: tx.id,
    });
  };

  const handleCloseMenu = () => {
    setContextMenu((prev) => ({ ...prev, isOpen: false }));
  };

  const getContextMenuItems = (transactionId: string): ContextMenuItem[] => {
    const tx = transactions.find((t) => t.id === transactionId);
    if (!tx) return [];

    const items: ContextMenuItem[] = [
      {
        label: t("common.edit", "Modifica"),
        icon: <Edit size={16} />,
        onClick: () => onEdit(tx),
      },
      {
        label: t("common.delete", "Elimina"),
        icon: <Trash2 size={16} />,
        onClick: () => deleteTransaction(transactionId),
        variant: "destructive",
        disabled: tx.type !== "TRANSFER" && tx.type !== "SET",
      },
    ];

    return items;
  };

  // Group by date (purely presentational)
  const groupedByDate = useMemo(() => {
    const groups: Record<string, Transaction[]> = {};

    transactions.forEach((tx) => {
      const dateKey = tx.date;
      if (!groups[dateKey]) groups[dateKey] = [];
      groups[dateKey].push(tx);
    });

    return Object.entries(groups).sort(
      ([a], [b]) => new Date(b).getTime() - new Date(a).getTime()
    );
  }, [transactions]);

  const filterButtons: { type: FilterType; label: string }[] = [
    { type: "ALL", label: t("transactions.list.filter_all", "Tutte") },
    { type: "INCOME", label: t("transactions.list.filter_income", "Entrate") },
    { type: "EXPENSE", label: t("transactions.list.filter_expense", "Uscite") },
    {
      type: "TRANSFER",
      label: t("transactions.list.filter_transfer", "Giroconti"),
    },
  ];

  const formatDateHeader = (dateStr: string) => {
    const date = new Date(dateStr);
    const today = new Date();
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);

    if (date.toDateString() === today.toDateString()) return "Oggi";
    if (date.toDateString() === yesterday.toDateString()) return "Ieri";

    return date.toLocaleDateString("it-IT", {
      weekday: "long",
      day: "numeric",
      month: "long",
    });
  };

  if (transactions.length === 0 && !searchQuery && filterType === "ALL") {
    return (
      <div className="py-8">
        <EmptyState
          message={t("transactions.list.empty_desc")}
          action={
            <div className="flex gap-3">
              <Button
                onClick={onImport}
                variant="primary"
                icon={<Upload size={18} />}
              >
                {t("transactions.import_csv")}
              </Button>
              <Button
                onClick={onAdd}
                variant="secondary"
                icon={<Plus size={18} />}
              >
                {t("transactions.add_manual")}
              </Button>
            </div>
          }
        />
      </div>
    );
  }

  return (
    <div className="space-y-6 overflow-hidden max-w-full">
      {/* Filters & Search */}
      <div className="flex flex-col md:flex-row gap-4">
        {/* Search */}
        <div className="flex-1 relative">
          <Search
            size={18}
            className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
          />
          <input
            type="text"
            value={searchQuery}
            onChange={(e) => onSearchChange(e.target.value)}
            placeholder={t("transactions.list.search_placeholder")}
            className="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          />
        </div>

        {/* Type Filters */}
        <div className="flex flex-wrap gap-2">
          {filterButtons.map((btn) => (
            <button
              key={btn.type}
              onClick={() => onFilterChange(btn.type)}
              className={`px-4 py-2 text-sm font-medium rounded-lg transition-colors ${
                filterType === btn.type
                  ? "bg-blue-500 text-white"
                  : "bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700"
              }`}
            >
              {btn.label}
            </button>
          ))}
        </div>
      </div>

      {/* Transaction Groups */}
      <div className="space-y-6 max-h-[60vh] overflow-y-auto pr-2">
        {groupedByDate.map(([date, txs]) => (
          <div key={date}>
            <h3 className="text-sm font-bold text-slate-500 uppercase tracking-wider mb-3 px-1">
              {formatDateHeader(date)}
            </h3>
            <div className="space-y-2">
              {txs.map((tx) => (
                <TransactionCard
                  key={tx.id}
                  transaction={tx}
                  onClick={(e) => handleTransactionClick(e!, tx)}
                />
              ))}
            </div>
          </div>
        ))}

        {transactions.length === 0 && (
          <div className="text-center py-12 text-slate-500">
            Nessuna transazione corrisponde ai filtri
          </div>
        )}
      </div>

      {/* Context Menu */}
      <ContextMenu
        isOpen={contextMenu.isOpen}
        position={contextMenu.position}
        onClose={handleCloseMenu}
        items={getContextMenuItems(contextMenu.transactionId)}
      />
    </div>
  );
};

export default TransactionList;
