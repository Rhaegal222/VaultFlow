"use client";

import React from "react";
import { ArrowRight } from "lucide-react";
import { Link } from "@/core/routing";
import { useTranslation } from "react-i18next";
import { formatCurrency, cn } from "../../../shared/utils";

interface WidgetCardProps {
  title: string;
  subtitle?: string;
  icon?: React.ReactNode;
  iconClassName?: string;
  metric?: string;
  metricLabel?: string;
  detailsLink?: string;
  className?: string;
  glowColor?: "blue" | "emerald" | "purple" | "amber" | "rose" | "teal";
  children: React.ReactNode;
}

const WidgetCard: React.FC<WidgetCardProps> = ({
  title,
  subtitle,
  icon,
  iconClassName,
  metric,
  metricLabel,
  detailsLink,
  className,
  glowColor = "blue",
  children,
}) => {
  const { t } = useTranslation();

  const getGlowColor = () => {
    switch (glowColor) {
      case "emerald":
        return "bg-emerald-500/5 dark:bg-emerald-500/10";
      case "purple":
        return "bg-purple-500/5 dark:bg-purple-500/10";
      case "amber":
        return "bg-amber-500/5 dark:bg-amber-500/10";
      case "rose":
        return "bg-rose-500/5 dark:bg-rose-500/10";
      case "teal":
        return "bg-teal-500/5 dark:bg-teal-500/10";
      case "blue":
      default:
        return "bg-blue-500/5 dark:bg-blue-500/10";
    }
  };

  return (
    <div
      className={cn(
        "bg-white dark:bg-slate-900 rounded-2xl p-4 text-slate-900 dark:text-white shadow-sm dark:shadow-xl border border-slate-100 dark:border-slate-800 relative overflow-hidden transition-all duration-300 h-full flex flex-col",
        className
      )}
    >
      {/* Background Glow */}
      <div
        className={cn(
          "absolute top-0 right-0 w-64 h-64 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none",
          getGlowColor()
        )}
      />

      {/* Header */}
      <div className="relative z-10 shrink-0 mb-4">
        <div className="flex justify-between items-start">
          <div className="flex items-center gap-3">
            {icon && (
              <div
                className={cn(
                  "w-12 h-12 rounded-xl flex items-center justify-center shrink-0",
                  iconClassName
                )}
              >
                {icon}
              </div>
            )}
            <div>
              <h3 className="font-bold text-lg text-slate-800 dark:text-white">
                {title}
              </h3>
              {subtitle && (
                <p className="text-sm font-medium text-slate-500 dark:text-slate-400">
                  {subtitle}
                </p>
              )}
            </div>
          </div>

          {metric && (
            <div className="text-right">
              {metricLabel && (
                <p className="text-[10px] uppercase font-bold text-slate-400 mb-1">
                  {metricLabel}
                </p>
              )}
              <span className="text-2xl font-bold text-slate-800 dark:text-white">
                {metric}
              </span>
            </div>
          )}
        </div>

        {/* Details Link */}
        {detailsLink && (
          <Link
            to={detailsLink}
            className="text-xs font-bold text-emerald-500 hover:text-emerald-400 flex items-center gap-1 mt-2"
          >
            {t("common.details", "Dettagli")} <ArrowRight size={14} />
          </Link>
        )}
      </div>

      {/* Content */}
      <div className="relative z-10 flex-1">{children}</div>
    </div>
  );
};

export default WidgetCard;
