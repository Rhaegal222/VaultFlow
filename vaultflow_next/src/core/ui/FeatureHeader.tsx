"use client";

import React from "react";

interface FeatureHeaderProps {
  icon: React.ReactNode;
  title: string;
  subtitle: React.ReactNode;
  actions?: React.ReactNode;
  className?: string;
  color?: "blue" | "emerald" | "purple" | "rose"; // Supported colors
}

const colorStyles = {
  blue: "bg-blue-500/10 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400",
  emerald:
    "bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400",
  purple:
    "bg-purple-500/10 dark:bg-purple-500/20 text-purple-600 dark:text-purple-400",
  rose: "bg-rose-500/10 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400",
};

const FeatureHeader: React.FC<FeatureHeaderProps> = ({
  icon,
  title,
  subtitle,
  actions,
  className = "",
  color = "blue",
}) => {
  return (
    <div
      className={`flex flex-col md:flex-row justify-between items-start md:items-center gap-4 ${className}`}
    >
      <div className="flex items-center gap-3">
        <div className={`p-3 rounded-xl ${colorStyles[color]}`}>{icon}</div>
        <div>
          <h2 className="text-xl font-bold text-slate-800 dark:text-white">
            {title}
          </h2>
          <p className="text-slate-500 dark:text-slate-400 text-sm">
            {subtitle}
          </p>
        </div>
      </div>

      {actions && (
        <div className="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
          {actions}
        </div>
      )}
    </div>
  );
};

export default FeatureHeader;
