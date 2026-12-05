"use client";

import React, { useMemo, useState } from "react";
import { useFinance } from "../context/FinanceContext";
import {
  getSystemInsights,
  getMonthlyStrategyTasks,
  formatCurrency,
} from "../services/financeService";
import {
  X,
  Bell,
  AlertTriangle,
  Lightbulb,
  CheckCircle2,
  ShieldAlert,
  Download,
  LogOut,
  CheckCheck,
  ListTodo,
  ArrowRight,
  Circle,
} from "lucide-react";
import { YearlyData } from "../types";
import { useTranslation } from "react-i18next";
import { Button } from "../core/ui";

interface NotificationCenterProps {
  isOpen: boolean;
  onClose: () => void;
  onLogout: () => void;
  initialTab?: "ALERTS" | "STRATEGY";
}

const NotificationCenter: React.FC<NotificationCenterProps> = ({
  isOpen,
  onClose,
  onLogout,
  initialTab = "ALERTS",
}) => {
  const {
    financials,
    configuration,
    transactions,
    notifications,
    isDirty,
    markNotificationRead,
    clearNotifications,
    toggleTask,
    activeYear,
    viewMonth,
  } = useFinance();
  const { t, i18n } = useTranslation();

  // Get localized month name
  const monthNames = t("common.month_names", {
    returnObjects: true,
  }) as string[];
  const currentMonthName = monthNames?.[viewMonth] || "";

  const [activeTab, setActiveTab] = useState<"ALERTS" | "STRATEGY">(initialTab);

  // Sync tab with props if opened
  React.useEffect(() => {
    if (isOpen) setActiveTab(initialTab);
  }, [isOpen, initialTab]);

  // Construct current data object for the insight engine
  const currentYearData: YearlyData = useMemo(
    () => ({
      financials,
      configuration,
      transactions,
      isFinalized: false,
      globalBalances: { funds: {}, assets: {} },
      months: {}, // Satisfy type requirement
    }),
    [financials, configuration, transactions]
  );

  // Generate Data
  const systemInsights = useMemo(
    () => getSystemInsights(currentYearData, isDirty),
    [currentYearData, isDirty]
  );
  const strategyTasks = useMemo(
    () => getMonthlyStrategyTasks(financials, configuration, viewMonth),
    [financials, configuration, viewMonth]
  );

  const allItems = [...systemInsights, ...notifications];
  const unreadCount = allItems.filter((n) => !n.isRead).length;

  if (!isOpen) return null;

  return (
    <>
      {/* Backdrop */}
      <div
        className="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60] transition-opacity duration-300"
        onClick={onClose}
      />

      {/* Offcanvas Panel */}
      <div className="fixed top-0 right-0 h-full w-full max-w-sm bg-white dark:bg-slate-900 shadow-2xl z-[70] border-l border-slate-200 dark:border-slate-800 flex flex-col animate-in slide-in-from-right duration-300">
        {/* Header */}
        <div className="flex items-center justify-between p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50">
          <div className="flex items-center gap-2">
            <h2 className="font-bold text-lg text-slate-800 dark:text-white">
              {t("notifications.title")}
            </h2>
          </div>
          <Button
            onClick={onClose}
            variant="ghost"
            className="p-2 text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors h-auto w-auto"
          >
            <X size={20} />
          </Button>
        </div>

        {/* Tab Switcher */}
        <div className="flex p-2 gap-2 border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30">
          <Button
            onClick={() => setActiveTab("STRATEGY")}
            variant="ghost"
            className={`flex-1 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all flex items-center justify-center gap-2 h-auto ${
              activeTab === "STRATEGY"
                ? "bg-emerald-500 text-white shadow-md hover:bg-emerald-600 hover:text-white"
                : "text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-800"
            }`}
          >
            <ListTodo size={14} /> {t("notifications.tab_strategy")}
          </Button>
          <Button
            onClick={() => setActiveTab("ALERTS")}
            variant="ghost"
            className={`flex-1 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all flex items-center justify-center gap-2 h-auto ${
              activeTab === "ALERTS"
                ? "bg-slate-800 text-white shadow-md hover:bg-slate-700 hover:text-white"
                : "text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-800"
            }`}
          >
            <Bell size={14} /> {t("notifications.tab_alerts")}
            {unreadCount > 0 && (
              <span className="bg-rose-500 text-white text-[9px] px-1.5 py-0.5 rounded-full">
                {unreadCount}
              </span>
            )}
          </Button>
        </div>

        {/* Scrollable Body */}
        <div className="flex-1 overflow-y-auto custom-scrollbar p-4 space-y-4">
          {/* TAB: STRATEGY (Bancomat Inverso) */}
          {activeTab === "STRATEGY" && (
            <div className="space-y-4 animate-in fade-in slide-in-from-left-4 duration-300">
              <div className="bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/30 p-3 rounded-xl">
                <h4 className="text-xs font-bold text-blue-700 dark:text-blue-300 mb-1 flex items-center gap-2">
                  <ListTodo size={14} /> {t("notifications.protocol.title")} -{" "}
                  {currentMonthName} {activeYear}
                </h4>
                <p className="text-[11px] text-blue-600/80 dark:text-blue-400/80 leading-snug">
                  {t("notifications.protocol.desc")}
                </p>
              </div>

              <div className="space-y-3 relative">
                {/* Vertical Line */}
                <div className="absolute left-[19px] top-4 bottom-4 w-0.5 bg-slate-200 dark:bg-slate-800 z-0"></div>

                {strategyTasks.map((task, index) => (
                  <div
                    key={task.id}
                    onClick={() => toggleTask(task.id)}
                    className={`relative z-10 flex gap-4 p-4 rounded-xl border cursor-pointer transition-all hover:shadow-md ${
                      task.isCompleted
                        ? "bg-emerald-50/50 dark:bg-emerald-900/10 border-emerald-200 dark:border-emerald-800/30 opacity-60"
                        : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800"
                    }`}
                  >
                    <div
                      className={`w-10 h-10 rounded-full flex items-center justify-center shrink-0 border-2 transition-colors ${
                        task.isCompleted
                          ? "bg-emerald-500 border-emerald-500 text-white"
                          : "bg-slate-100 dark:bg-slate-800 border-slate-300 dark:border-slate-600 text-slate-500"
                      }`}
                    >
                      {task.isCompleted ? (
                        <CheckCheck size={18} />
                      ) : (
                        <span className="font-bold text-sm">{task.step}</span>
                      )}
                    </div>

                    <div className="flex-1 pt-0.5">
                      <h4
                        className={`text-sm font-bold ${
                          task.isCompleted
                            ? "text-emerald-700 dark:text-emerald-400 line-through decoration-2"
                            : "text-slate-800 dark:text-white"
                        }`}
                      >
                        {task.label}
                      </h4>
                      {task.targetAmount !== undefined && (
                        <div className="flex items-center gap-2 mt-1">
                          <span
                            className={`text-xs font-mono font-bold px-2 py-0.5 rounded ${
                              task.isCompleted
                                ? "bg-emerald-200/50 text-emerald-700"
                                : "bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"
                            }`}
                          >
                            {formatCurrency(task.targetAmount, i18n.language)}
                          </span>
                          {task.actionType === "TRANSFER" &&
                            !task.isCompleted && (
                              <span className="text-[10px] text-orange-500 font-bold uppercase flex items-center gap-1">
                                <ArrowRight size={10} />{" "}
                                {t("notifications.protocol.transfer")}
                              </span>
                            )}
                        </div>
                      )}
                    </div>

                    <div className="pt-2">
                      <Circle
                        size={20}
                        className={
                          task.isCompleted
                            ? "fill-emerald-500 text-emerald-500"
                            : "text-slate-300"
                        }
                      />
                    </div>
                  </div>
                ))}
              </div>

              {strategyTasks.every((t) => t.isCompleted) && (
                <div className="text-center py-6 animate-in zoom-in duration-300">
                  <div className="inline-flex p-3 bg-emerald-100 dark:bg-emerald-900/30 rounded-full mb-3 text-emerald-600 dark:text-emerald-400">
                    <CheckCheck size={32} />
                  </div>
                  <h3 className="font-bold text-emerald-600 dark:text-emerald-400">
                    {t("notifications.protocol.all_done")}
                  </h3>
                  <p className="text-xs text-slate-500 mt-1">
                    {t("notifications.protocol.aligned")}
                  </p>
                </div>
              )}
            </div>
          )}

          {/* TAB: ALERTS (Standard Notifications) */}
          {activeTab === "ALERTS" && (
            <div className="space-y-4 animate-in fade-in slide-in-from-right-4 duration-300">
              {/* 1. System Insights (Real-time) */}
              {systemInsights.length > 0 && (
                <div className="space-y-3">
                  <h3 className="text-xs font-bold text-slate-400 uppercase tracking-wider px-1">
                    {t("notifications.alerts.attention")}
                  </h3>
                  {systemInsights.map((item) => (
                    <div
                      key={item.id}
                      className={`p-4 rounded-xl border flex gap-3 ${
                        item.type === "ALERT"
                          ? "bg-rose-50 dark:bg-rose-900/10 border-rose-200 dark:border-rose-800/50"
                          : "bg-blue-50 dark:bg-blue-900/10 border-blue-200 dark:border-blue-800/50"
                      }`}
                    >
                      <div className="shrink-0 pt-0.5">
                        {item.type === "ALERT" ? (
                          <AlertTriangle size={18} className="text-rose-500" />
                        ) : (
                          <Lightbulb size={18} className="text-blue-500" />
                        )}
                      </div>
                      <div>
                        <h4
                          className={`text-sm font-bold mb-1 ${
                            item.type === "ALERT"
                              ? "text-rose-700 dark:text-rose-400"
                              : "text-blue-700 dark:text-blue-400"
                          }`}
                        >
                          {item.title}
                        </h4>
                        <p className="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                          {item.message}
                        </p>
                      </div>
                    </div>
                  ))}
                </div>
              )}

              {/* 2. History (Persistent) */}
              <div className="space-y-3">
                <div className="flex justify-between items-center px-1">
                  <h3 className="text-xs font-bold text-slate-400 uppercase tracking-wider">
                    {t("notifications.alerts.history")}
                  </h3>
                  {notifications.length > 0 && (
                    <Button
                      onClick={clearNotifications}
                      variant="ghost"
                      className="text-[10px] text-slate-400 hover:text-rose-500 h-auto w-auto p-0 hover:bg-transparent"
                    >
                      {t("notifications.alerts.clear")}
                    </Button>
                  )}
                </div>

                {notifications.length === 0 ? (
                  <div className="text-center py-8 text-slate-500 text-sm italic">
                    {t("notifications.alerts.empty")}
                  </div>
                ) : (
                  notifications.map((item) => (
                    <div
                      key={item.id}
                      className={`relative p-4 rounded-xl border flex gap-3 bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 ${
                        item.isRead ? "opacity-60" : ""
                      }`}
                    >
                      <div className="shrink-0 pt-0.5">
                        {item.type === "ALERT" && (
                          <ShieldAlert size={18} className="text-rose-500" />
                        )}
                        {item.type === "TIP" && (
                          <Lightbulb size={18} className="text-amber-500" />
                        )}
                        {item.type === "MILESTONE" && (
                          <CheckCircle2
                            size={18}
                            className="text-emerald-500"
                          />
                        )}
                      </div>
                      <div className="flex-1">
                        <h4 className="text-sm font-bold text-slate-800 dark:text-slate-200 mb-1">
                          {item.title}
                        </h4>
                        <p className="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                          {item.message}
                        </p>
                        <span className="text-[10px] text-slate-300 dark:text-slate-600 mt-2 block">
                          {new Date(item.timestamp).toLocaleTimeString([], {
                            hour: "2-digit",
                            minute: "2-digit",
                          })}
                        </span>
                      </div>
                      {/* Toggle switch for read/unread */}
                      <button
                        onClick={(e) => {
                          e.stopPropagation();
                          markNotificationRead(item.id);
                        }}
                        className={`relative w-10 h-6 rounded-full transition-colors ${
                          item.isRead
                            ? "bg-slate-300 dark:bg-slate-600"
                            : "bg-blue-500"
                        }`}
                        title={item.isRead ? "Già letto" : "Segna come letto"}
                      >
                        <span
                          className={`absolute top-1 w-4 h-4 rounded-full bg-white transition-transform ${
                            item.isRead ? "left-5" : "left-1"
                          }`}
                        />
                      </button>
                    </div>
                  ))
                )}
              </div>
            </div>
          )}
        </div>

        {/* Footer - Security Status */}
        <div className="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50">
          {isDirty ? (
            <div className="space-y-3">
              <div className="flex items-center gap-2 text-orange-500 text-xs font-bold uppercase tracking-wider">
                <ShieldAlert size={14} />{" "}
                {t("notifications.alerts.security_title")}
              </div>
              <p className="text-xs text-slate-500 dark:text-slate-400">
                {t("notifications.alerts.security_msg")}
              </p>
              <Button
                onClick={onLogout}
                variant="ghost"
                className="w-full py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-sm font-bold flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20 transition-all h-auto"
              >
                <Download size={16} /> {t("notifications.alerts.save_exit")}
              </Button>
            </div>
          ) : (
            <div className="flex items-center justify-between text-emerald-600 dark:text-emerald-500">
              <div className="flex items-center gap-2 text-xs font-bold">
                <CheckCircle2 size={14} /> {t("notifications.alerts.secure")}
              </div>
              <Button
                onClick={onLogout}
                variant="ghost"
                className="text-xs hover:underline text-slate-500 p-0 h-auto hover:bg-transparent font-normal"
              >
                {t("notifications.alerts.logout")}
              </Button>
            </div>
          )}
        </div>
      </div>
    </>
  );
};

export default NotificationCenter;
