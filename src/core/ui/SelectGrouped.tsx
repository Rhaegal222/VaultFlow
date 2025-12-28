import React from "react";
import { ChevronDown } from "lucide-react";

interface SelectOption {
  value: string;
  label: string;
  disabled?: boolean;
}

interface SelectOptionGroup {
  label: string;
  options: SelectOption[];
}

interface SelectGroupedProps
  extends Omit<React.SelectHTMLAttributes<HTMLSelectElement>, "size"> {
  /** Select label */
  label?: string;
  /** Error message */
  error?: string;
  /** Option groups */
  groups: SelectOptionGroup[];
  /** Placeholder option */
  placeholder?: string;
  /** Select size */
  size?: "sm" | "md" | "lg";
  /** Full width */
  fullWidth?: boolean;
}

/**
 * SelectGrouped Component
 * Select dropdown with optgroup support for categorized options
 */
const SelectGrouped: React.FC<SelectGroupedProps> = ({
  label,
  error,
  groups,
  placeholder,
  size = "md",
  fullWidth = true,
  className = "",
  ...props
}) => {
  const sizeStyles = {
    sm: "pl-3 pr-8 py-1.5 text-sm",
    md: "pl-4 pr-10 py-2.5 text-sm",
    lg: "pl-5 pr-12 py-3 text-base",
  };

  const selectStyles = `
    w-full appearance-none bg-white dark:bg-slate-900 border rounded-xl text-slate-900 dark:text-white
    focus:outline-none focus:ring-2 cursor-pointer
    transition-all disabled:opacity-50 disabled:cursor-not-allowed
    ${
      error
        ? "border-rose-500 focus:ring-rose-500/30 focus:border-rose-500"
        : "border-slate-300 dark:border-slate-700 focus:ring-blue-500/30 focus:border-blue-500 hover:border-slate-400 dark:hover:border-slate-600"
    }
    ${sizeStyles[size]}
  `;

  return (
    <div className={fullWidth ? "w-full" : ""}>
      {label && (
        <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
          {label}
        </label>
      )}
      <div className="relative group">
        <select className={`${selectStyles} ${className}`} {...props}>
          {placeholder && <option value="">{placeholder}</option>}
          {groups.map((group) => (
            <optgroup key={group.label} label={group.label}>
              {group.options.map((opt) => (
                <option
                  key={opt.value}
                  value={opt.value}
                  disabled={opt.disabled}
                >
                  {opt.label}
                </option>
              ))}
            </optgroup>
          ))}
        </select>
        <ChevronDown
          className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none group-hover:text-slate-400 transition-colors"
          size={16}
        />
      </div>
      {error && <p className="text-xs text-rose-500 mt-1 ml-1">{error}</p>}
    </div>
  );
};

export default SelectGrouped;
