import React from "react";

type ButtonColor = "blue" | "purple" | "emerald" | "rose" | "slate";
type ButtonSize = "xs" | "sm" | "md";

interface ActionButtonProps {
  onClick: (e: React.MouseEvent) => void;
  label: string;
  icon?: React.ReactNode;
  color?: ButtonColor;
  size?: ButtonSize;
  disabled?: boolean;
  className?: string;
  fullWidth?: boolean;
}

const colorMap: Record<
  ButtonColor,
  { bg: string; hover: string; shadow: string }
> = {
  blue: {
    bg: "bg-blue-600",
    hover: "hover:bg-blue-500",
    shadow: "shadow-blue-500/10",
  },
  purple: {
    bg: "bg-purple-600",
    hover: "hover:bg-purple-500",
    shadow: "shadow-purple-500/10",
  },
  emerald: {
    bg: "bg-emerald-600",
    hover: "hover:bg-emerald-500",
    shadow: "shadow-emerald-500/20",
  },
  rose: {
    bg: "bg-rose-600",
    hover: "hover:bg-rose-500",
    shadow: "shadow-rose-500/10",
  },
  slate: {
    bg: "bg-slate-900 dark:bg-white",
    hover: "hover:opacity-90",
    shadow: "",
  },
};

const sizeMap: Record<ButtonSize, string> = {
  xs: "text-xs px-3 py-1.5 rounded-lg",
  sm: "text-sm px-4 py-2 rounded-lg",
  md: "text-sm px-5 py-2.5 rounded-xl",
};

const ActionButton: React.FC<ActionButtonProps> = ({
  onClick,
  label,
  icon,
  color = "emerald",
  size = "md",
  disabled = false,
  className = "",
  fullWidth = false,
}) => {
  const colors = colorMap[color];
  const sizeClasses = sizeMap[size];

  const textColor =
    color === "slate" ? "text-white dark:text-slate-900" : "text-white";

  return (
    <button
      onClick={onClick}
      disabled={disabled}
      className={`
        ${colors.bg} ${colors.hover} ${textColor}
        ${sizeClasses}
        font-bold flex items-center gap-2 
        shadow-md ${colors.shadow}
        transition-all active:scale-95
        disabled:opacity-50 disabled:cursor-not-allowed
        ${fullWidth ? "w-full justify-center" : ""}
        ${className}
      `
        .trim()
        .replace(/\s+/g, " ")}
    >
      {icon}
      {label}
    </button>
  );
};

export default ActionButton;
