"use client";

import React from "react";

interface InputCurrencyProps
  extends Omit<
    React.InputHTMLAttributes<HTMLInputElement>,
    "onChange" | "value" | "size"
  > {
  label?: string;
  value: number | string;
  onChange: (value: number) => void;
  symbol?: string;
  placeholder?: string;
  hint?: string;
  size?: "sm" | "md" | "lg";
  focusColor?: "blue" | "purple" | "amber" | "emerald";
  disabled?: boolean;
  className?: string;
}

/**
 * InputCurrency - Currency input with symbol on the left
 * @example
 * <InputCurrency value={amount} onChange={setAmount} />
 * <InputCurrency value={amount} onChange={setAmount} focusColor="purple" size="lg" />
 */
const InputCurrency: React.FC<InputCurrencyProps> = ({
  label,
  value,
  onChange,
  symbol = "€",
  placeholder = "0",
  hint,
  size = "md",
  focusColor = "blue",
  disabled = false,
  className = "",
  ...props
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

  const focusClasses = {
    blue: "focus:border-blue-500 focus:ring-blue-500/30",
    purple: "focus:border-purple-500 focus:ring-purple-500/30",
    amber: "focus:border-amber-500 focus:ring-amber-500/30",
    emerald: "focus:border-emerald-500 focus:ring-emerald-500/30",
  };

  return (
    <div
      className={`w-full ${
        disabled ? "opacity-60 cursor-not-allowed" : ""
      } ${className}`}
    >
      {label && (
        <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
          {label}
        </label>
      )}
      <div className="relative">
        <span
          className={`absolute top-1/2 -translate-y-1/2 text-slate-400 font-bold z-10 ${symbolSizes[size]}`}
        >
          {symbol}
        </span>
        <input
          type="number"
          value={value}
          onChange={(e) =>
            !disabled && onChange(parseFloat(e.target.value) || 0)
          }
          placeholder={placeholder}
          disabled={disabled}
          className={`w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 ${
            focusClasses[focusColor]
          } hover:border-slate-400 dark:hover:border-slate-600 transition-all ${
            sizeStyles[size]
          } ${
            disabled
              ? "bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-800 text-slate-400 cursor-not-allowed"
              : ""
          }`}
          {...props}
        />
      </div>
      {hint && <p className="text-xs text-slate-500 mt-1 ml-1">{hint}</p>}
    </div>
  );
};

export default InputCurrency;
