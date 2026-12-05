"use client";

import React from "react";

interface ConfigurationCardProps {
  icon: React.ReactNode;
  title: string | React.ReactNode;
  subtitle?: string | React.ReactNode;
  topRightValue?: string | React.ReactNode;
  topRightLabel?: string;
  topRightValueClassName?: string;
  children: React.ReactNode;
  className?: string;
  onDelete?: () => void;
  headerAction?: React.ReactNode;
  onClick?: () => void;
}

export const ConfigurationCard: React.FC<ConfigurationCardProps> = ({
  icon,
  title,
  subtitle,
  topRightValue,
  topRightLabel,
  topRightValueClassName = "",
  children,
  className = "",
  onDelete,
  headerAction,
  onClick,
}) => {
  return (
    <div
      onClick={onClick}
      className={`bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm ${
        onClick ? "cursor-pointer" : ""
      } ${className}`}
    >
      <div className="flex justify-between items-start">
        <div className="flex items-start gap-4">
          <div className="p-3 bg-slate-100 dark:bg-slate-800 rounded-xl text-slate-600 dark:text-slate-300">
            {icon}
          </div>
          <div>
            {typeof title === "string" ? (
              <h3 className="text-lg font-bold text-slate-800 dark:text-white leading-tight">
                {title}
              </h3>
            ) : (
              title
            )}
            {subtitle && (
              <div className="text-sm text-slate-500 mt-1 font-medium">
                {subtitle}
              </div>
            )}
          </div>
        </div>

        <div className="flex flex-col items-end gap-2 text-right">
          {topRightValue && (
            <div>
              {topRightLabel && (
                <p className="text-[10px] uppercase font-bold text-slate-400 mb-0.5">
                  {topRightLabel}
                </p>
              )}
              <div
                className={`text-xl font-bold font-mono text-slate-800 dark:text-white ${topRightValueClassName}`}
              >
                {topRightValue}
              </div>
            </div>
          )}
          <div className="flex items-center gap-2">
            {headerAction}
            {onDelete && (
              <button
                onClick={(e) => {
                  e.stopPropagation();
                  onDelete();
                }}
                className="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-colors"
                title="Rimuovi"
              >
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  width="18"
                  height="18"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                >
                  <path d="M3 6h18" />
                  <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                  <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                </svg>
              </button>
            )}
          </div>
        </div>
      </div>

      <div className="pt-2">{children}</div>
    </div>
  );
};
