import React from "react";
import { ChevronDown } from "lucide-react";
import { useTranslation } from "react-i18next";
import { Frequency } from "../../shared/types";

interface SelectFrequencyProps {
  value: Frequency;
  onChange: (value: Frequency) => void;
  size?: "sm" | "md" | "lg";
  focusColor?: "blue" | "purple" | "amber" | "emerald";
  className?: string;
}

// Frequency options with localization keys
const FREQUENCY_OPTIONS: { value: Frequency; labelKey: string }[] = [
  { value: "WEEKLY", labelKey: "frequency.weekly" },
  { value: "BIWEEKLY", labelKey: "frequency.biweekly" },
  { value: "MONTHLY", labelKey: "frequency.monthly" },
  { value: "QUARTERLY", labelKey: "frequency.quarterly" },
  { value: "BIANNUAL", labelKey: "frequency.biannual" },
  { value: "ANNUAL", labelKey: "frequency.annual" },
];

/**
 * SelectFrequency - Dropdown for selecting payment frequency
 * @example
 * <SelectFrequency value={frequency} onChange={setFrequency} />
 */
const SelectFrequency: React.FC<SelectFrequencyProps> = ({
  value,
  onChange,
  size = "md",
  focusColor = "blue",
  className = "",
}) => {
  const { t } = useTranslation();

  const sizeClasses = {
    sm: "py-2 text-sm px-3 pr-7",
    md: "py-3 text-base px-4 pr-10",
    lg: "py-4 text-lg px-4 pr-12",
  };

  const iconSizes = {
    sm: 14,
    md: 18,
    lg: 20,
  };

  const iconPos = {
    sm: "right-2",
    md: "right-3",
    lg: "right-4",
  };

  const focusClasses = {
    blue: "focus:border-blue-500",
    purple: "focus:border-purple-500",
    amber: "focus:border-amber-500",
    emerald: "focus:border-emerald-500",
  };

  return (
    <div className={`relative ${className}`}>
      <select
        value={value}
        onChange={(e) => onChange(e.target.value as Frequency)}
        className={`w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl ${sizeClasses[size]} text-slate-900 dark:text-white ${focusClasses[focusColor]} outline-none font-medium transition-colors appearance-none cursor-pointer`}
      >
        {FREQUENCY_OPTIONS.map((opt) => (
          <option key={opt.value} value={opt.value}>
            {t(opt.labelKey, opt.value)}
          </option>
        ))}
      </select>
      <ChevronDown
        className={`absolute ${iconPos[size]} top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none`}
        size={iconSizes[size]}
      />
    </div>
  );
};

export default SelectFrequency;
