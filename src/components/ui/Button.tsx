import React from "react";
import { Loader2 } from "lucide-react";

interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  /** Visual variant */
  variant?: "primary" | "secondary" | "danger" | "ghost";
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

/**
 * Atomic Button Component
 * Standardized button for all UI interactions
 */
const Button: React.FC<ButtonProps> = ({
  variant = "primary",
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

  const variantStyles = {
    primary:
      "bg-blue-600 hover:bg-blue-500 text-white focus:ring-blue-500 shadow-lg shadow-blue-900/20",
    secondary:
      "bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 focus:ring-slate-500",
    danger:
      "bg-rose-600 hover:bg-rose-500 text-white focus:ring-rose-500 shadow-lg shadow-rose-900/20",
    ghost:
      "bg-transparent hover:bg-slate-800 text-slate-400 hover:text-white focus:ring-slate-500",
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
      className={`${baseStyles} ${variantStyles[variant]} ${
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
