import React from "react";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../../services/financeService";
import { Frequency } from "../../../types";
import { useTranslation } from "react-i18next";
import { SelectFrequency } from "./UIComponents";

interface RecurrenceInputProps {
  amount: number;
  frequency: Frequency;
  onChange: (updates: { amount?: number; frequency?: Frequency }) => void;
  currencySymbol?: string;
}

export const RecurrenceInput: React.FC<RecurrenceInputProps> = ({
  amount,
  frequency,
  onChange,
  currencySymbol = "€",
}) => {
  const { t } = useTranslation();
  const monthlyImpact = normalizeToMonthly(amount, frequency);
  const annualTotal = monthlyImpact * 12;

  // Logic: Show the *OTHER* value as the helper text.
  // If editing Annual, show Monthly impact.
  // If editing Monthly, show Annual total.
  const helperText =
    frequency === "ANNUAL" || frequency === "BIENNIAL"
      ? `${formatCurrency(monthlyImpact)} / ${t("frequency.monthly")}`
      : `${formatCurrency(annualTotal)} / ${t("frequency.annual")}`;

  return (
    <div className="flex flex-col items-end gap-1">
      <div className="flex items-center gap-2 w-full">
        <div className="relative w-28">
          <span className="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs">
            {currencySymbol}
          </span>
          <input
            type="number"
            value={amount}
            onChange={(e) => onChange({ amount: Number(e.target.value) })}
            className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg pl-6 pr-2 py-2 text-sm font-mono text-right text-slate-900 dark:text-white focus:border-emerald-500 transition-colors outline-none"
          />
        </div>
        <SelectFrequency
          value={frequency}
          onChange={(v: Frequency) => onChange({ frequency: v })}
          className="flex-1"
        />
      </div>
      <div className="text-[10px] font-mono font-bold text-blue-500 dark:text-blue-400 uppercase">
        {helperText}
      </div>
    </div>
  );
};
