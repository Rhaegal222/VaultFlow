import React from "react";

interface InputCurrencyProps {
  label?: string;
  value: number;
  onChange: (value: number) => void;
  symbol?: string;
  placeholder?: string;
  hint?: string;
  size?: "sm" | "md" | "lg";
  disabled?: boolean;
}

/**
 * InputCurrency - Currency input with symbol prefix
 */
const InputCurrency: React.FC<InputCurrencyProps> = ({
  label,
  value,
  onChange,
  symbol = "€",
  placeholder = "0",
  hint,
  size = "md",
  disabled = false,
}) => {
  const sizeStyles = {
    sm: "py-1.5 pl-7 pr-3 text-sm",
    md: "py-2.5 pl-8 pr-4 text-sm",
    lg: "py-3 pl-9 pr-5 text-base",
  };

  const symbolSizes = {
    sm: "left-2.5 text-xs",
    md: "left-3 text-sm",
    lg: "left-3.5 text-base",
  };

  return (
    <div
      className={`w-full ${disabled ? "opacity-60 cursor-not-allowed" : ""}`}
    >
      {label && (
        <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
          {label}
        </label>
      )}
      <div className="relative">
        <span
          className={`absolute top-1/2 -translate-y-1/2 text-slate-500 font-medium z-10 ${symbolSizes[size]}`}
        >
          {symbol}
        </span>
        <input
          type="number"
          value={value}
          onChange={(e) => !disabled && onChange(Number(e.target.value))}
          placeholder={placeholder}
          disabled={disabled}
          className={`w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl font-mono text-right text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 hover:border-slate-400 dark:hover:border-slate-600 transition-all ${
            sizeStyles[size]
          } ${
            disabled
              ? "bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-800 text-slate-400 cursor-not-allowed"
              : ""
          }`}
        />
      </div>
      {hint && <p className="text-xs text-slate-500 mt-1 ml-1">{hint}</p>}
    </div>
  );
};

export default InputCurrency;
