import React from "react";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../../services/financeService";
import { Frequency } from "../../../types";
import { useTranslation } from "react-i18next";
import { SelectFrequency, InputCurrency } from "./UIComponents";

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
        <InputCurrency
          value={amount}
          onChange={(v: number) => onChange({ amount: v })}
          hideLabel={true}
          className="w-28"
        />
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
