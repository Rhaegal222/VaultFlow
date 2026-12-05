"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import {
  ArrowUpCircle,
  ArrowDownCircle,
  RefreshCw,
  CheckCircle,
} from "lucide-react";
import { Transaction } from "../../domain/types";

interface TransactionCardProps {
  transaction: Transaction;
  onClick?: (e: React.MouseEvent) => void;
}

const TransactionCard: React.FC<TransactionCardProps> = ({
  transaction,
  onClick,
}) => {
  const { t } = useTranslation();

  const isIncome = transaction.type === "INCOME";
  const isTransfer = transaction.type === "TRANSFER";
  const isSet = transaction.type === "SET";

  // For SET, we determine direction by which asset ID is present
  // toAssetId present = Increase (Green)
  // fromAssetId present = Decrease (Red)
  const isPositive = isIncome || (isSet && !!transaction.toAssetId);
  const isNeutral = isTransfer; // Transfers are neutral color-wise

  const getIcon = () => {
    if (isNeutral) return <RefreshCw size={18} className="text-slate-500" />;
    if (isPositive)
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
      className="group flex items-center gap-3 p-4 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl hover:border-blue-300 dark:hover:border-blue-600 hover:shadow-md transition-all cursor-pointer w-full"
    >
      {/* Type Icon */}
      <div
        className={`p-2.5 rounded-xl flex-shrink-0 ${
          isPositive
            ? "bg-emerald-100 dark:bg-emerald-900/30"
            : isNeutral
            ? "bg-slate-100 dark:bg-slate-700"
            : "bg-rose-100 dark:bg-rose-900/30"
        }`}
      >
        {getIcon()}
      </div>

      {/* Description & Date - w-0 forces flex child to respect parent width */}
      <div className="flex-1 w-0">
        <p
          className="font-medium text-slate-800 dark:text-white text-sm overflow-hidden text-ellipsis whitespace-nowrap"
          title={transaction.description}
        >
          {transaction.description}
        </p>
        <span className="text-xs text-slate-500">
          {formatDate(transaction.date)}
        </span>
      </div>

      {/* Status Badge - only on desktop */}
      {transaction.importSource === "CSV" && (
        <span className="hidden md:inline-block text-xs text-blue-600 bg-blue-50 dark:bg-blue-900/20 px-2 py-1 rounded-full flex-shrink-0">
          {t("transactions.card.imported", "Importata")}
        </span>
      )}

      {/* Amount */}
      <div className="text-right flex-shrink-0">
        <p
          className={`text-base font-mono font-bold whitespace-nowrap ${
            isPositive
              ? "text-emerald-500"
              : isNeutral
              ? "text-slate-500"
              : "text-rose-500"
          }`}
        >
          {isPositive ? "+" : isNeutral ? "" : "-"}€
          {transaction.amount.toFixed(2)}
        </p>
      </div>
    </div>
  );
};

export default TransactionCard;
