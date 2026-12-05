"use client";

import React from "react";

interface ProgressBarProps {
  /** Current value */
  value: number;
  /** Target value */
  target: number;
  /** Visual variant */
  variant?: "linear" | "circular";
  /** Color theme */
  color?: "emerald" | "blue" | "amber" | "rose";
  /** Size */
  size?: "sm" | "md" | "lg";
  /** Show percentage label */
  showLabel?: boolean;
  /** Show value labels (current / target) */
  showValues?: boolean;
  /** Custom class */
  className?: string;
}

/**
 * Generic Progress Bar Component
 * Supports linear and circular variants
 */
const ProgressBar: React.FC<ProgressBarProps> = ({
  value,
  target,
  variant = "linear",
  color = "emerald",
  size = "md",
  showLabel = false,
  showValues = false,
  className = "",
}) => {
  const percent =
    target > 0 ? Math.min(100, Math.round((value / target) * 100)) : 0;

  const colorStyles = {
    emerald: {
      fill: "bg-emerald-500",
      track: "bg-emerald-100 dark:bg-emerald-900/30",
      text: "text-emerald-600 dark:text-emerald-400",
      stroke: "stroke-emerald-500",
    },
    blue: {
      fill: "bg-blue-500",
      track: "bg-blue-100 dark:bg-blue-900/30",
      text: "text-blue-600 dark:text-blue-400",
      stroke: "stroke-blue-500",
    },
    amber: {
      fill: "bg-amber-500",
      track: "bg-amber-100 dark:bg-amber-900/30",
      text: "text-amber-600 dark:text-amber-400",
      stroke: "stroke-amber-500",
    },
    rose: {
      fill: "bg-rose-500",
      track: "bg-rose-100 dark:bg-rose-900/30",
      text: "text-rose-600 dark:text-rose-400",
      stroke: "stroke-rose-500",
    },
  };

  const sizeStyles = {
    sm: { height: "h-1.5", circleSize: 48, strokeWidth: 4 },
    md: { height: "h-2", circleSize: 64, strokeWidth: 5 },
    lg: { height: "h-3", circleSize: 80, strokeWidth: 6 },
  };

  const colors = colorStyles[color];
  const sizes = sizeStyles[size];

  if (variant === "circular") {
    const radius = (sizes.circleSize - sizes.strokeWidth) / 2;
    const circumference = 2 * Math.PI * radius;
    const offset = circumference - (percent / 100) * circumference;

    return (
      <div
        className={`relative inline-flex items-center justify-center ${className}`}
      >
        <svg
          width={sizes.circleSize}
          height={sizes.circleSize}
          className="transform -rotate-90"
        >
          {/* Track */}
          <circle
            cx={sizes.circleSize / 2}
            cy={sizes.circleSize / 2}
            r={radius}
            fill="none"
            stroke="currentColor"
            strokeWidth={sizes.strokeWidth}
            className="text-slate-200 dark:text-slate-700"
          />
          {/* Progress */}
          <circle
            cx={sizes.circleSize / 2}
            cy={sizes.circleSize / 2}
            r={radius}
            fill="none"
            strokeWidth={sizes.strokeWidth}
            strokeLinecap="round"
            strokeDasharray={circumference}
            strokeDashoffset={offset}
            className={colors.stroke}
            style={{ transition: "stroke-dashoffset 0.5s ease" }}
          />
        </svg>
        {showLabel && (
          <span
            className={`absolute font-bold text-sm ${colors.text}`}
            style={{ fontSize: sizes.circleSize / 4 }}
          >
            {percent}%
          </span>
        )}
      </div>
    );
  }

  // Linear variant
  return (
    <div className={className}>
      {(showLabel || showValues) && (
        <div className="flex justify-between text-xs mb-1">
          {showValues && (
            <span className="text-slate-500">
              {value.toLocaleString()} / {target.toLocaleString()}
            </span>
          )}
          {showLabel && (
            <span className={`font-bold ${colors.text}`}>{percent}%</span>
          )}
        </div>
      )}
      <div
        className={`${sizes.height} bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden`}
      >
        <div
          className={`h-full ${colors.fill} rounded-full transition-all duration-500`}
          style={{ width: `${percent}%` }}
        />
      </div>
    </div>
  );
};

export default ProgressBar;
