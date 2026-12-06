"use client";

import React from "react";
import { Loader2 } from "lucide-react";

export type ButtonColor =
  | "blue"
  | "purple"
  | "emerald"
  | "rose"
  | "slate"
  | "amber";

interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  /** Visual variant */
  variant?: "primary" | "secondary" | "danger" | "ghost";
  /** Button color scheme (for primary variant mainly) */
  color?: ButtonColor;
  /** Button size */
  size?: "sm" | "md" | "lg";
  /** Loading state */
  loading?: boolean;
  /** Icon to display before children */
  icon?: React.ReactNode;
  /** Full width */
  fullWidth?: boolean;
  /** Circular shape (icon only) */
  circle?: boolean;
}

const colorStyles: Record<
  ButtonColor,
  { bg: string; ring: string; shadow: string }
> = {
  blue: {
    bg: "bg-blue-600 hover:bg-blue-500 text-white",
    ring: "focus:ring-blue-500",
    shadow: "shadow-lg shadow-blue-500/10",
  },
  purple: {
    bg: "bg-purple-600 hover:bg-purple-500 text-white",
    ring: "focus:ring-purple-500",
    shadow: "shadow-lg shadow-purple-500/10",
  },
  emerald: {
    bg: "bg-emerald-600 hover:bg-emerald-500 text-white",
    ring: "focus:ring-emerald-500",
    shadow: "shadow-lg shadow-emerald-500/10",
  },
  rose: {
    bg: "bg-rose-600 hover:bg-rose-500 text-white",
    ring: "focus:ring-rose-500",
    shadow: "shadow-lg shadow-rose-500/10",
  },
  amber: {
    bg: "bg-amber-600 hover:bg-amber-500 text-white",
    ring: "focus:ring-amber-500",
    shadow: "shadow-lg shadow-amber-500/10",
  },
  slate: {
    bg: "bg-slate-900 hover:bg-slate-800 dark:bg-white dark:hover:bg-slate-200 text-white dark:text-slate-900",
    ring: "focus:ring-slate-500",
    shadow: "shadow-lg shadow-slate-900/10",
  },
};

/**
 * Atomic Button Component
 * Standardized button for all UI interactions
 */
const Button: React.FC<ButtonProps> = ({
  variant = "primary",
  color = "blue",
  size = "md",
  loading = false,
  icon,
  fullWidth = false,
  children,
  disabled,
  className = "",
  ...props
}) => {
  const baseStyles =
    "inline-flex items-center justify-center gap-2 font-bold rounded-xl transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-slate-900 disabled:opacity-50 disabled:cursor-not-allowed";

  const getVariantStyles = () => {
    switch (variant) {
      case "primary":
        const scheme = colorStyles[color];
        return `${scheme.bg} ${scheme.ring} ${scheme.shadow}`;
      case "secondary":
        return "bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 focus:ring-slate-500";
      case "danger":
        // Alias for primary rose
        const dangerScheme = colorStyles["rose"];
        return `${dangerScheme.bg} ${dangerScheme.ring} ${dangerScheme.shadow}`;
      case "ghost":
        return "bg-transparent hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white focus:ring-slate-500";
      default:
        return "";
    }
  };

  const sizeStyles = {
    sm: "px-3 py-1.5 text-xs",
    md: "px-4 py-2 text-sm",
    lg: "px-5 py-2.5 text-sm",
  };

  // Circle size mapping for perfect circles
  const circleSizeStyles = {
    sm: "w-8 h-8",
    md: "w-10 h-10",
    lg: "w-12 h-12",
  };

  return (
    <button
      className={`${baseStyles} ${getVariantStyles()} ${
        props.circle
          ? `rounded-full ${circleSizeStyles[size]} !p-0`
          : sizeStyles[size]
      } ${fullWidth ? "w-full" : ""} ${className}`}
      disabled={disabled || loading}
      {...props}
    >
      {loading ? (
        <Loader2
          size={size === "sm" ? 14 : size === "md" ? 16 : 18}
          className="animate-spin"
        />
      ) : icon ? (
        icon
      ) : null}
      {!props.circle && children}
    </button>
  );
};

export default Button;
