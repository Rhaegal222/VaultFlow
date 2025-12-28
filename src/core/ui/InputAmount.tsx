import React from "react";

interface InputAmountProps {
  value: number | string;
  onChange: (value: number) => void;
  placeholder?: string;
  size?: "sm" | "md" | "lg";
  focusColor?: "blue" | "purple" | "amber" | "emerald";
  className?: string;
}

/**
 * InputAmount - Currency input with € symbol on the left
 * @example
 * <InputAmount value={amount} onChange={setAmount} />
 */
const InputAmount: React.FC<InputAmountProps> = ({
  value,
  onChange,
  placeholder = "0.00",
  size = "md",
  focusColor = "blue",
  className = "",
}) => {
  const sizeClasses = {
    sm: "py-2 text-sm pl-7 pr-2",
    md: "py-3 text-lg pl-10 pr-4",
    lg: "py-4 text-xl pl-12 pr-4",
  };

  const iconSizes = {
    sm: "left-2 text-sm",
    md: "left-4 text-base",
    lg: "left-4 text-lg",
  };

  const focusClasses = {
    blue: "focus:border-blue-500",
    purple: "focus:border-purple-500",
    amber: "focus:border-amber-500",
    emerald: "focus:border-emerald-500",
  };

  return (
    <div className={`relative ${className}`}>
      <span
        className={`absolute ${iconSizes[size]} top-1/2 -translate-y-1/2 text-slate-400 font-bold`}
      >
        €
      </span>
      <input
        type="number"
        value={value}
        onChange={(e) => onChange(parseFloat(e.target.value) || 0)}
        placeholder={placeholder}
        className={`w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl ${sizeClasses[size]} text-slate-900 dark:text-white ${focusClasses[focusColor]} outline-none font-mono font-bold transition-colors`}
      />
    </div>
  );
};

export default InputAmount;
