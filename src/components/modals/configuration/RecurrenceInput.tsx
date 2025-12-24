import React from "react";
import { useTranslation } from "react-i18next";
import { Frequency } from "../../../types";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../../services/financeService";
import { InputCurrency, Select } from "../../../core/ui";

interface RecurrenceInputProps {
  amount: number;
  frequency: Frequency;
  onChange: (updates: { amount?: number; frequency?: Frequency }) => void;
}

const FREQUENCY_OPTIONS = [
  { value: "WEEKLY", label: "Settimanale" },
  { value: "BIWEEKLY", label: "Bisettimanale" },
  { value: "MONTHLY", label: "Mensile" },
  { value: "QUARTERLY", label: "Trimestrale" },
  { value: "BIANNUAL", label: "Semestrale" },
  { value: "ANNUAL", label: "Annuale" },
  { value: "BIENNIAL", label: "Biennale" },
];

export const RecurrenceInput: React.FC<RecurrenceInputProps> = ({
  amount,
  frequency,
  onChange,
}) => {
  const { t } = useTranslation();
  const monthlyImpact = normalizeToMonthly(amount, frequency);
  const annualTotal = monthlyImpact * 12;

  const helperText =
    frequency === "ANNUAL" || frequency === "BIENNIAL"
      ? `${formatCurrency(monthlyImpact)} / ${t("frequency.monthly", "mese")}`
      : `${formatCurrency(annualTotal)} / ${t("frequency.annual", "anno")}`;

  return (
    <div className="flex flex-col items-end gap-1">
      <div className="flex items-center gap-2 w-full">
        <div className="w-28">
          <InputCurrency
            value={amount}
            onChange={(v) => onChange({ amount: v })}
            size="sm"
          />
        </div>
        <div className="flex-1">
          <Select
            value={frequency}
            onChange={(e) =>
              onChange({ frequency: e.target.value as Frequency })
            }
            options={FREQUENCY_OPTIONS}
            size="sm"
          />
        </div>
      </div>
      <div className="text-[10px] font-mono font-bold text-blue-500 dark:text-blue-400 uppercase">
        {helperText}
      </div>
    </div>
  );
};
