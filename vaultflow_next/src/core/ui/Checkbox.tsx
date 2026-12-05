"use client";

import React from "react";
import { Check } from "lucide-react";

interface CheckboxProps
  extends Omit<React.InputHTMLAttributes<HTMLInputElement>, "type" | "size"> {
  /** Checkbox label */
  label?: string;
  /** Description text */
  description?: string;
  /** Checkbox size */
  size?: "sm" | "md" | "lg";
}

/**
 * Unified Checkbox Component
 * Custom styled checkbox with label support
 */
const Checkbox: React.FC<CheckboxProps> = ({
  label,
  description,
  size = "md",
  checked,
  className = "",
  ...props
}) => {
  const sizeStyles = {
    sm: { box: "w-4 h-4", icon: 10 },
    md: { box: "w-5 h-5", icon: 12 },
    lg: { box: "w-6 h-6", icon: 14 },
  };

  const sizes = sizeStyles[size];

  return (
    <label className="flex items-start gap-3 cursor-pointer group">
      <div className="relative mt-0.5">
        <input
          type="checkbox"
          checked={checked}
          className="sr-only"
          {...props}
        />
        <div
          className={`${
            sizes.box
          } rounded border-2 transition-all flex items-center justify-center ${
            checked
              ? "bg-blue-600 border-blue-600"
              : "bg-slate-900 border-slate-600 group-hover:border-slate-500"
          }`}
        >
          {checked && (
            <Check size={sizes.icon} className="text-white" strokeWidth={3} />
          )}
        </div>
      </div>
      {(label || description) && (
        <div>
          {label && (
            <span className="text-sm font-medium text-white">{label}</span>
          )}
          {description && (
            <p className="text-xs text-slate-400 mt-0.5">{description}</p>
          )}
        </div>
      )}
    </label>
  );
};

export default Checkbox;
