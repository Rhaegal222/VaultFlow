"use client";

import React from "react";

interface InputProps
  extends Omit<React.InputHTMLAttributes<HTMLInputElement>, "size"> {
  /** Input label */
  label?: string;
  /** Error message */
  error?: string;
  /** Helper text */
  hint?: string;
  /** Icon to display on left */
  icon?: React.ReactNode;
  /** Icon to display on right */
  iconRight?: React.ReactNode;
  /** Input size */
  size?: "sm" | "md" | "lg";
  /** Full width */
  fullWidth?: boolean;
}

/**
 * Unified Input Component
 * Supports text, email, password, number, tel, url, search
 */
const Input: React.FC<InputProps> = ({
  label,
  error,
  hint,
  icon,
  iconRight,
  size = "md",
  fullWidth = true,
  className = "",
  ...props
}) => {
  const sizeStyles = {
    sm: "px-3 py-1.5 text-sm",
    md: "px-4 py-2.5 text-sm",
    lg: "px-5 py-3 text-base",
  };

  const inputStyles = `
    w-full bg-white dark:bg-slate-900 border rounded-xl text-slate-900 dark:text-white
    placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2
    transition-all disabled:opacity-50 disabled:cursor-not-allowed
    ${
      error
        ? "border-rose-500 focus:ring-rose-500/30 focus:border-rose-500"
        : "border-slate-300 dark:border-slate-700 focus:ring-blue-500/30 focus:border-blue-500 hover:border-slate-400 dark:hover:border-slate-600"
    }
    ${icon ? "pl-10" : ""}
    ${iconRight ? "pr-10" : ""}
    ${sizeStyles[size]}
  `;

  return (
    <div className={fullWidth ? "w-full" : ""}>
      {label && (
        <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
          {label}
        </label>
      )}
      <div className="relative">
        {icon && (
          <span className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500">
            {icon}
          </span>
        )}
        <input className={`${inputStyles} ${className}`} {...props} />
        {iconRight && (
          <span className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500">
            {iconRight}
          </span>
        )}
      </div>
      {error && <p className="text-xs text-rose-500 mt-1 ml-1">{error}</p>}
      {hint && !error && (
        <p className="text-xs text-slate-500 mt-1 ml-1">{hint}</p>
      )}
    </div>
  );
};

export default Input;
