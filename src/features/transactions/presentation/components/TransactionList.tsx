import React, { useState, useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Search, Filter, Plus, Upload } from "lucide-react";
import { Transaction, TransactionType } from "../../domain/types";
import TransactionCard from "./TransactionCard";
import { Button, Input, EmptyState } from "../../../../core/ui";

interface TransactionListProps {
  transactions: Transaction[];
  onEdit: (transaction: Transaction) => void;
  onAdd: () => void;
  onImport: () => void;
}

type FilterType = "ALL" | TransactionType;

const TransactionList: React.FC<TransactionListProps> = ({
  transactions,
  onEdit,
  onAdd,
  onImport,
}) => {
  const { t } = useTranslation();
  const [searchQuery, setSearchQuery] = useState("");
  const [filterType, setFilterType] = useState<FilterType>("ALL");

  // Filter transactions
  const filteredTransactions = useMemo(() => {
    let result = [...transactions];

    // Filter by type
    if (filterType !== "ALL") {
      result = result.filter((tx) => tx.type === filterType);
    }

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
  }, [transactions, filterType, searchQuery]);

  // Calculate stats
  const stats = useMemo(() => {
    const income = filteredTransactions
      .filter((tx) => tx.type === "INCOME")
      .reduce((sum, tx) => sum + tx.amount, 0);

    const expense = filteredTransactions
      .filter((tx) => tx.type === "EXPENSE")
      .reduce((sum, tx) => sum + tx.amount, 0);

    return { income, expense, balance: income - expense };
  }, [filteredTransactions]);

  // Group by date
  const groupedByDate = useMemo(() => {
    const groups: Record<string, Transaction[]> = {};

    filteredTransactions.forEach((tx) => {
      const dateKey = tx.date;
      if (!groups[dateKey]) groups[dateKey] = [];
      groups[dateKey].push(tx);
    });

    return Object.entries(groups).sort(
      ([a], [b]) => new Date(b).getTime() - new Date(a).getTime()
    );
  }, [filteredTransactions]);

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

  if (transactions.length === 0) {
    return (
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
    );
  }

  return (
    <div className="space-y-6">
      {/* Stats Bar */}
      <div className="grid grid-cols-3 gap-4">
        <div className="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-xl p-4">
          <p className="text-xs uppercase font-bold text-emerald-600 mb-1">
            {t("transactions.stats.total_income")}
          </p>
          <p className="text-xl font-mono font-bold text-emerald-500">
            +€{stats.income.toFixed(2)}
          </p>
        </div>
        <div className="bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-xl p-4">
          <p className="text-xs uppercase font-bold text-rose-600 mb-1">
            {t("transactions.stats.total_expense")}
          </p>
          <p className="text-xl font-mono font-bold text-rose-500">
            -€{stats.expense.toFixed(2)}
          </p>
        </div>
        <div className="bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4">
          <p className="text-xs uppercase font-bold text-slate-500 mb-1">
            {t("transactions.stats.balance")}
          </p>
          <p
            className={`text-xl font-mono font-bold ${
              stats.balance >= 0 ? "text-emerald-500" : "text-rose-500"
            }`}
          >
            {stats.balance >= 0 ? "+" : ""}€{stats.balance.toFixed(2)}
          </p>
        </div>
      </div>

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
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder={t("transactions.list.search_placeholder")}
            className="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          />
        </div>

        {/* Type Filters */}
        <div className="flex gap-2">
          {filterButtons.map((btn) => (
            <button
              key={btn.type}
              onClick={() => setFilterType(btn.type)}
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
      <div className="space-y-6">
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
                  onClick={() => onEdit(tx)}
                />
              ))}
            </div>
          </div>
        ))}
      </div>

      {filteredTransactions.length === 0 && transactions.length > 0 && (
        <div className="text-center py-12 text-slate-500">
          Nessuna transazione corrisponde ai filtri
        </div>
      )}
    </div>
  );
};

export default TransactionList;
