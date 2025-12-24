import React from "react";
import { CheckCircle2, ChevronDown } from "lucide-react";
import { useTranslation } from "react-i18next";

export const InfoBox = ({ children }: { children: React.ReactNode }) => (
  <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3 rounded-lg flex gap-3 text-sm text-blue-800 dark:text-blue-300 mb-2">
    <div className="mt-0.5">
      <CheckCircle2 size={16} />
    </div>
    <p className="leading-snug">{children}</p>
  </div>
);

interface StepIndicatorProps {
  num: number;
  label: string;
  active: boolean;
  done: boolean;
  onClick?: () => void;
}

export const StepIndicator: React.FC<StepIndicatorProps> = ({
  num,
  label,
  active,
  done,
  onClick,
}) => {
  const baseClasses =
    "flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold transition-all";

  const stateClasses = active
    ? "bg-emerald-600 text-white shadow-md shadow-emerald-500/20"
    : done
    ? "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400"
    : "bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400";

  const cursorClass = onClick ? "cursor-pointer hover:opacity-80" : "";

  return (
    <div
      onClick={onClick}
      className={`${baseClasses} ${stateClasses} ${cursorClass}`}
    >
      <span
        className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold ${
          active
            ? "bg-white/20 text-white"
            : done
            ? "bg-emerald-200 dark:bg-emerald-800 text-emerald-700 dark:text-emerald-300"
            : "bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-400"
        }`}
      >
        {done ? <CheckCircle2 size={12} /> : num}
      </span>
      <span className="whitespace-nowrap">{label}</span>
    </div>
  );
};

export const InputCurrency = ({
  label,
  value,
  onChange,
  type = "number",
  hideLabel = false,
  className = "",
}: any) => (
  <div className={className}>
    {!hideLabel && (
      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
        {label}
      </label>
    )}
    <div className="relative">
      {type === "number" && (
        <span className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-sm">
          €
        </span>
      )}
      <input
        type={type}
        className={`w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg py-2 ${
          type === "number"
            ? "pl-8 pr-4 font-mono text-right"
            : "px-4 font-medium"
        } text-slate-900 dark:text-white focus:ring-1 focus:ring-emerald-500 outline-none transition-colors text-sm`}
        value={value}
        onChange={(e) =>
          onChange(type === "number" ? Number(e.target.value) : e.target.value)
        }
      />
    </div>
  </div>
);

export const Select = ({
  label,
  value,
  onChange,
  options,
  className = "",
  placeholder = "",
}: any) => (
  <div className={className}>
    {label && (
      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
        {label}
      </label>
    )}
    <div className="relative">
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 outline-none focus:border-emerald-500 transition-colors h-[38px] appearance-none cursor-pointer pr-8"
      >
        {placeholder && (
          <option value="" disabled>
            {placeholder}
          </option>
        )}
        {options.map((opt: any) => (
          <option key={opt.value} value={opt.value}>
            {opt.label}
          </option>
        ))}
      </select>
      <div className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
        <ChevronDown size={14} />
      </div>
    </div>
  </div>
);

export const SelectFrequency = ({
  value,
  onChange,
  options,
  label,
  className = "",
}: any) => {
  const { t } = useTranslation();

  const defaultOptions = [
    { value: "WEEKLY", label: t("frequency.weekly") },
    { value: "BIWEEKLY", label: t("frequency.biweekly") },
    { value: "MONTHLY", label: t("frequency.monthly") },
    { value: "QUARTERLY", label: t("frequency.quarterly") },
    { value: "BIANNUAL", label: t("frequency.biannual") },
    { value: "ANNUAL", label: t("frequency.annual") },
    { value: "BIENNIAL", label: t("frequency.biennial") },
  ];

  const finalOptions = options || defaultOptions;

  return (
    <Select
      label={label}
      value={value}
      onChange={onChange}
      options={finalOptions}
      className={className}
    />
  );
};
