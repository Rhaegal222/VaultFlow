import React from "react";
import { useTranslation } from "react-i18next";
import {
  ArrowUpCircle,
  ArrowDownCircle,
  RefreshCw,
  CheckCircle,
  Tag,
} from "lucide-react";
import { Transaction, DEFAULT_CATEGORIES } from "../../domain/types";

interface TransactionCardProps {
  transaction: Transaction;
  onClick?: () => void;
}

const TransactionCard: React.FC<TransactionCardProps> = ({
  transaction,
  onClick,
}) => {
  const { t } = useTranslation();

  const category = DEFAULT_CATEGORIES.find(
    (c) => c.id === transaction.categoryId
  );
  const isIncome = transaction.type === "INCOME";
  const isTransfer = transaction.type === "TRANSFER";

  const getIcon = () => {
    if (isTransfer) return <RefreshCw size={18} className="text-slate-500" />;
    if (isIncome)
      return <ArrowDownCircle size={18} className="text-emerald-500" />;
    return <ArrowUpCircle size={18} className="text-rose-500" />;
  };

  const formatDate = (dateStr: string) => {
    const date = new Date(dateStr);
    return date.toLocaleDateString("it-IT", {
      day: "2-digit",
      month: "short",
    });
  };

  return (
    <div
      onClick={onClick}
      className="group flex items-center gap-4 p-4 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl hover:border-blue-300 dark:hover:border-blue-600 hover:shadow-md transition-all cursor-pointer"
    >
      {/* Type Icon */}
      <div
        className={`p-2.5 rounded-xl ${
          isIncome
            ? "bg-emerald-100 dark:bg-emerald-900/30"
            : isTransfer
            ? "bg-slate-100 dark:bg-slate-700"
            : "bg-rose-100 dark:bg-rose-900/30"
        }`}
      >
        {getIcon()}
      </div>

      {/* Description & Category */}
      <div className="flex-1 min-w-0">
        <p className="font-medium text-slate-800 dark:text-white truncate">
          {transaction.description}
        </p>
        <div className="flex items-center gap-2 mt-0.5">
          <span className="text-xs text-slate-500">
            {formatDate(transaction.date)}
          </span>
          {category && (
            <>
              <span className="text-slate-300">•</span>
              <span
                className="text-xs font-medium px-1.5 py-0.5 rounded"
                style={{
                  backgroundColor: `${category.color}20`,
                  color: category.color,
                }}
              >
                {category.icon}{" "}
                {t(`transactions.categories.${category.id}`, category.name)}
              </span>
            </>
          )}
        </div>
      </div>

      {/* Status Badges */}
      <div className="hidden md:flex items-center gap-2">
        {transaction.isReconciled && (
          <span className="flex items-center gap-1 text-xs text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 px-2 py-1 rounded-full">
            <CheckCircle size={12} />
            {t("transactions.card.reconciled")}
          </span>
        )}
        {transaction.importSource === "CSV" && (
          <span className="text-xs text-blue-600 bg-blue-50 dark:bg-blue-900/20 px-2 py-1 rounded-full">
            {t("transactions.card.imported")}
          </span>
        )}
      </div>

      {/* Amount */}
      <div className="text-right">
        <p
          className={`text-lg font-mono font-bold ${
            isIncome
              ? "text-emerald-500"
              : isTransfer
              ? "text-slate-500"
              : "text-rose-500"
          }`}
        >
          {isIncome ? "+" : isTransfer ? "" : "-"}€
          {transaction.amount.toFixed(2)}
        </p>
      </div>
    </div>
  );
};

export default TransactionCard;
