"use client";

import React from "react";

interface ToggleProps {
  /** Toggle label */
  label?: string;
  /** Whether toggle is on */
  checked: boolean;
  /** Change handler */
  onChange: (checked: boolean) => void;
  /** Toggle size */
  size?: "sm" | "md" | "lg";
  /** Disabled state */
  disabled?: boolean;
  /** Additional class names */
  className?: string;
}

/**
 * Toggle Component
 * Consistent on/off switch for configuration rows
 */
const Toggle: React.FC<ToggleProps> = ({
  label,
  checked,
  onChange,
  size = "md",
  disabled = false,
  className = "",
}) => {
  const sizes = {
    sm: { track: "w-8 h-4", thumb: "w-3 h-3", translate: "translate-x-4" },
    md: { track: "w-10 h-5", thumb: "w-4 h-4", translate: "translate-x-5" },
    lg: { track: "w-12 h-6", thumb: "w-5 h-5", translate: "translate-x-6" },
  };

  const s = sizes[size];

  return (
    <label
      className={`inline-flex items-center gap-3 cursor-pointer ${
        disabled ? "opacity-50 cursor-not-allowed" : ""
      } ${className}`}
    >
      <button
        type="button"
        role="switch"
        aria-checked={checked}
        disabled={disabled}
        onClick={() => !disabled && onChange(!checked)}
        className={`
          relative ${
            s.track
          } rounded-full transition-colors duration-200 ease-in-out
          focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 focus:ring-offset-slate-900
          ${checked ? "bg-blue-600" : "bg-slate-700"}
        `}
      >
        <span
          className={`
            absolute top-0.5 left-0.5 ${s.thumb} bg-white rounded-full shadow
            transition-transform duration-200 ease-in-out
            ${checked ? s.translate : "translate-x-0"}
          `}
        />
      </button>
      {label && (
        <span className="text-sm text-slate-700 dark:text-slate-300 select-none">
          {label}
        </span>
      )}
    </label>
  );
};

export default Toggle;
