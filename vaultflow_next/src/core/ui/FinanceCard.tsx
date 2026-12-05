"use client";

import React, { useState } from "react";
import { ChevronDown, ChevronRight } from "lucide-react";
import { formatCurrency } from "../../services/financeService";

// Utility: Round to 2 decimals
const roundCurrency = (amount: number): number =>
  Math.round(amount * 100) / 100;

interface FinanceCardProps {
  /** Icon component or element */
  icon: React.ReactNode;
  /** Card title */
  title: string;
  /** Subtitle or description */
  subtitle?: string;
  /** Primary value (monetary) */
  value: number;
  /** Secondary value with label */
  secondaryValue?: { amount: number; label: string };
  /** Progress towards target */
  progress?: { current: number; target: number };
  /** Locale for currency formatting */
  locale?: string;
  /** Currency code */
  currency?: string;
  /** Actions slot (buttons) */
  actions?: React.ReactNode;
  /** Whether card is expandable */
  expandable?: boolean;
  /** Initial expanded state */
  defaultExpanded?: boolean;
  /** Children rendered when expanded */
  children?: React.ReactNode;
  /** Click handler for non-expandable cards */
  onClick?: () => void;
  /** Variant styling */
  variant?: "default" | "compact" | "highlight";
  /** Status badge */
  status?: { label: string; color: "emerald" | "amber" | "blue" | "rose" };
}

/**
 * Generic Finance Card Component
 * Reusable for Assets, Funds, Income sources
 */
const FinanceCard: React.FC<FinanceCardProps> = ({
  icon,
  title,
  subtitle,
  value,
  secondaryValue,
  progress,
  locale = "it",
  currency = "EUR",
  actions,
  expandable = false,
  defaultExpanded = false,
  children,
  onClick,
  variant = "default",
  status,
}) => {
  const [isExpanded, setIsExpanded] = useState(defaultExpanded);

  const handleClick = () => {
    if (expandable) {
      setIsExpanded(!isExpanded);
    } else if (onClick) {
      onClick();
    }
  };

  const progressPercent = progress
    ? Math.min(
        100,
        Math.round((progress.current / (progress.target || 1)) * 100)
      )
    : 0;

  const variantStyles = {
    default:
      "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800",
    compact:
      "bg-slate-50 dark:bg-slate-900/50 border-slate-100 dark:border-slate-800/50",
    highlight:
      "bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border-blue-200 dark:border-blue-800",
  };

  const statusColors = {
    emerald:
      "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400",
    amber:
      "bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400",
    blue: "bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400",
    rose: "bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400",
  };

  return (
    <div
      className={`rounded-2xl border overflow-hidden transition-all ${
        variantStyles[variant]
      } ${expandable || onClick ? "cursor-pointer hover:shadow-md" : ""}`}
    >
      {/* Header */}
      <div
        className={`p-4 flex items-center gap-4 ${
          expandable || onClick
            ? "hover:bg-slate-50 dark:hover:bg-slate-800/50"
            : ""
        }`}
        onClick={handleClick}
      >
        {/* Icon */}
        <div
          className={`p-2.5 rounded-xl shrink-0 ${
            isExpanded
              ? "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400"
              : "bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400"
          }`}
        >
          {icon}
        </div>

        {/* Title & Subtitle */}
        <div className="flex-1 min-w-0">
          <div className="flex items-center gap-2">
            <h4 className="font-bold text-slate-800 dark:text-white truncate">
              {title}
            </h4>
            {status && (
              <span
                className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                  statusColors[status.color]
                }`}
              >
                {status.label}
              </span>
            )}
          </div>
          {subtitle && (
            <p className="text-sm text-slate-500 dark:text-slate-400 truncate">
              {subtitle}
            </p>
          )}
        </div>

        {/* Values */}
        <div className="text-right shrink-0">
          <p className="text-xl font-bold font-mono text-slate-900 dark:text-white">
            {formatCurrency(roundCurrency(value), locale, currency)}
          </p>
          {secondaryValue && (
            <p className="text-xs text-emerald-500 font-bold">
              +
              {formatCurrency(
                roundCurrency(secondaryValue.amount),
                locale,
                currency
              )}{" "}
              <span className="text-slate-400 font-normal">
                {secondaryValue.label}
              </span>
            </p>
          )}
        </div>

        {/* Expand Icon */}
        {expandable && (
          <div className="text-slate-400 dark:text-slate-500">
            {isExpanded ? (
              <ChevronDown size={20} />
            ) : (
              <ChevronRight size={20} />
            )}
          </div>
        )}
      </div>

      {/* Progress Bar */}
      {progress && progress.target > 0 && (
        <div className="px-4 pb-3">
          <div className="flex justify-between text-xs mb-1">
            <span className="text-slate-500">
              {formatCurrency(
                roundCurrency(progress.current),
                locale,
                currency
              )}{" "}
              /{" "}
              {formatCurrency(roundCurrency(progress.target), locale, currency)}
            </span>
            <span className="font-bold text-slate-600 dark:text-slate-400">
              {progressPercent}%
            </span>
          </div>
          <div className="h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
            <div
              className="h-full bg-emerald-500 rounded-full transition-all duration-500"
              style={{ width: `${progressPercent}%` }}
            />
          </div>
        </div>
      )}

      {/* Expanded Content */}
      {expandable && isExpanded && children && (
        <div className="px-4 pb-4 bg-slate-50 dark:bg-slate-950/50 border-t border-slate-200 dark:border-slate-800">
          {children}
        </div>
      )}

      {/* Actions Footer */}
      {actions && (
        <div className="px-4 pb-4 pt-2 border-t border-slate-100 dark:border-slate-800/50">
          {actions}
        </div>
      )}
    </div>
  );
};

export default FinanceCard;
