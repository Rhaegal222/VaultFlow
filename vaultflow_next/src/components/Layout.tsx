"use client";

import React, { useState } from "react";
import { NavLink, useLocation, useNavigate } from "@/core/routing";
import {
  LayoutDashboard,
  PiggyBank,
  WalletCards,
  Bell,
  Menu,
  X,
  Calculator,
  TrendingUp,
  Settings,
  ChevronDown,
  Plus,
  Lock,
  Unlock,
  Trash2,
  LogOut,
  Download,
  AlertTriangle,
  ChevronLeft,
  ChevronRight,
  Calendar,
  Globe,
  Car,
  Building2,
  Coins,
  ReceiptEuro,
  Save,
  Wallet,
  Banknote,
  Receipt,
  Eye,
  EyeOff,
  Home,
  FileText,
} from "lucide-react";
import { useFinance } from "../context/FinanceContext";
import {
  formatCurrency,
  calculateMonthlyProgress,
  calculateAnnualProgress,
  getSystemInsights,
} from "../services/financeService";
import { StatementStatus } from "../types";
import ConfigurationModal from "./modals/configuration";
import ThemeToggle from "./ThemeToggle";
import PrivacyToggle from "./PrivacyToggle";
import NotificationToast from "./NotificationToast";
import NotificationCenter from "./NotificationCenter";
import { Button, AppFooter, Dropdown } from "../core/ui";
import { VaultFlowLogo, VaultFlowIcon } from "./icons/BrandIcons";
import { useTranslation } from "react-i18next";
import PasswordModal from "./modals/PasswordModal";
import { usePrivacy } from "../context/PrivacyContext";
import { ConflictResolverModal } from "./ConflictResolverModal";
import CloudConnectModal from "./modals/CloudConnectModal";
import { useSync } from "../context/SyncContext";
import { Cloud, Loader2, AlertTriangle as AlertIcon } from "lucide-react"; // Renamed to avoid name clash if needed or reuse

const Layout = ({ children }: { children?: React.ReactNode }) => {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [configOpen, setConfigOpen] = useState(false);
  const [configStep, setConfigStep] = useState<number | undefined>(undefined);
  const [cloudModalOpen, setCloudModalOpen] = useState(false);

  const [logoutModalOpen, setLogoutModalOpen] = useState(false);

  const handleOpenConfig = (step: number = 0) => {
    setConfigStep(step);
    setConfigOpen(true);
  };

  const handleOpenCloud = () => {
    setCloudModalOpen(true);
  };

  const handleCloseConfig = () => {
    setConfigOpen(false);
    setConfigStep(undefined);
  };
  const [notificationCenterOpen, setNotificationCenterOpen] = useState(false);
  const [activeNotifTab, setActiveNotifTab] = useState<"ALERTS" | "STRATEGY">(
    "ALERTS"
  );

  // Encryption state
  const [passwordModalOpen, setPasswordModalOpen] = useState(false);
  const [passwordModalMode, setPasswordModalMode] = useState<
    "ENCRYPT" | "DECRYPT"
  >("ENCRYPT");
  const [isEncrypting, setIsEncrypting] = useState(false);
  const [pendingSaveAction, setPendingSaveAction] = useState<
    "SAVE" | "SAVE_EXIT" | null
  >(null);

  const {
    isFirstRun,
    isDirty,
    setDirty,
    endSession,
    exportSession,
    notifications,
    financials,
    configuration,
    transactions,
    addNotification,
  } = useFinance();
  const { t } = useTranslation();
  const { isPrivacyMode, togglePrivacy } = usePrivacy();

  const systemInsights = getSystemInsights(
    {
      financials,
      configuration,
      transactions,
      isFinalized: false,
      months: {},
      globalBalances: { funds: {}, assets: {} },
    },
    isDirty
  );

  const unreadCount =
    notifications.filter((n) => !n.isRead).length + systemInsights.length;

  React.useEffect(() => {
    if (isFirstRun) {
      handleOpenConfig(1);
    }
  }, [isFirstRun]);

  const handleLogoutClick = () => {
    if (isDirty) {
      setLogoutModalOpen(true);
    } else {
      endSession();
    }
  };

  const handleOpenStrategy = () => {
    setActiveNotifTab("STRATEGY");
    setNotificationCenterOpen(true);
  };

  const handleOpenAlerts = () => {
    setActiveNotifTab("ALERTS");
    setNotificationCenterOpen(true);
  };

  // Open password modal for save
  const handleSaveAndExit = () => {
    setPendingSaveAction("SAVE_EXIT");
    setPasswordModalMode("ENCRYPT");
    setPasswordModalOpen(true);
  };

  const handleSaveOnly = () => {
    setPendingSaveAction("SAVE");
    setPasswordModalMode("ENCRYPT");
    setPasswordModalOpen(true);
  };

  // Perform encrypted save
  const handlePasswordConfirm = async (password: string) => {
    setIsEncrypting(true);
    try {
      const data = exportSession();
      const { encryptData } = await import("../services/cryptoService");
      const encryptedContent = await encryptData(data, password);

      const blob = new Blob([encryptedContent], {
        type: "application/json",
      });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `VaultFlow_${new Date()
        .toISOString()
        .slice(0, 10)}.vaultflow`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setPasswordModalOpen(false);
      addNotification(
        "MILESTONE",
        t("crypto.modal_title_encrypt"),
        `File crittografato scaricato.`
      );
      setDirty(false);

      if (pendingSaveAction === "SAVE_EXIT") {
        setTimeout(() => {
          endSession();
        }, 500);
      }
    } catch (error) {
      console.error("Encryption failed:", error);
      addNotification("ALERT", "Errore", "Crittografia fallita.");
    } finally {
      setIsEncrypting(false);
      setPendingSaveAction(null);
    }
  };

  return (
    <div className="min-h-screen flex bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-sans selection:bg-emerald-500/30 transition-colors duration-300">
      <NotificationToast />

      <NotificationCenter
        isOpen={notificationCenterOpen}
        onClose={() => setNotificationCenterOpen(false)}
        onLogout={handleLogoutClick}
        initialTab={activeNotifTab}
      />

      <ConfigurationModal
        isOpen={configOpen}
        onClose={handleCloseConfig}
        initialStep={configStep || 0}
      />

      <CloudConnectModal
        isOpen={cloudModalOpen}
        onClose={() => setCloudModalOpen(false)}
      />

      <PasswordModal
        isOpen={passwordModalOpen}
        onClose={() => setPasswordModalOpen(false)}
        onConfirm={handlePasswordConfirm}
        mode={passwordModalMode}
        isLoading={isEncrypting}
      />

      <ConflictResolverModal />

      {logoutModalOpen && (
        <div className="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-200">
          <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-md shadow-2xl p-6">
            <div className="flex items-center gap-3 text-orange-500 mb-4">
              <AlertTriangle size={32} />
              <h2 className="text-xl font-bold text-slate-900 dark:text-white">
                {t("sidebar.logout.title")}
              </h2>
            </div>
            <p className="text-slate-600 dark:text-slate-400 mb-6">
              {t("sidebar.logout.message")}
            </p>
            <div className="space-y-3">
              <button
                onClick={handleSaveAndExit}
                className="w-full py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20"
              >
                <Download size={18} /> {t("sidebar.logout.save_exit")}
              </button>
              <button
                onClick={endSession}
                className="w-full py-3 bg-slate-100 dark:bg-slate-800 hover:bg-rose-100 dark:hover:bg-rose-900/30 text-slate-700 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 font-medium rounded-xl flex items-center justify-center gap-2 transition-colors"
              >
                <LogOut size={18} /> {t("sidebar.logout.exit_nosave")}
              </button>
              <button
                onClick={() => setLogoutModalOpen(false)}
                className="w-full py-2 text-sm text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
              >
                {t("sidebar.logout.cancel")}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Desktop Sidebar (w-64) */}
      <aside className="hidden md:flex w-64 flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 fixed inset-y-0 left-0 z-40 overflow-y-auto custom-scrollbar transition-colors duration-300">
        <SidebarContent
          onOpenConfig={handleOpenConfig}
          onOpenStrategy={handleOpenStrategy}
          onItemClick={() => { }}
        />
      </aside>

      {/* Mobile Header */}
      <div className="md:hidden fixed top-0 left-0 right-0 h-16 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4 z-50 transition-colors duration-300">
        <VaultFlowLogo size={24} />
        <div className="flex items-center gap-2">
          <button
            onClick={handleLogoutClick}
            className="p-2 text-slate-600 dark:text-slate-300 relative"
          >
            <LogOut size={20} />
            {isDirty && (
              <span className="absolute top-2 right-2 w-2 h-2 bg-orange-500 rounded-full border border-white dark:border-slate-900"></span>
            )}
          </button>
          <PrivacyToggle />
          <ThemeToggle />
          <button
            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
            className="text-slate-600 dark:text-slate-300"
          >
            {mobileMenuOpen ? <X /> : <Menu />}
          </button>
        </div>
      </div>

      {/* Mobile Drawer */}
      {mobileMenuOpen && (
        <div className="md:hidden fixed inset-0 z-40 bg-white dark:bg-slate-950 pt-20 px-4">
          <SidebarContent
            onItemClick={() => setMobileMenuOpen(false)}
            onOpenConfig={handleOpenConfig}
            onOpenStrategy={handleOpenStrategy}
          />
        </div>
      )}

      {/* Main Content Area - Centered Layout */}
      <main className="flex-1 md:ml-64 flex flex-col items-center w-full transition-all duration-300 h-[100dvh] overflow-hidden">
        <div className="w-full max-w-7xl mx-auto p-4 md:p-8 mt-16 md:mt-0 space-y-8 h-full flex flex-col overflow-y-auto custom-scrollbar">
          <Header
            onLogout={handleLogoutClick}
            onSave={handleSaveOnly}
            isDirty={isDirty}
            onOpenNotifications={handleOpenAlerts}
            unreadCount={unreadCount}
            onOpenCloudSettings={handleOpenCloud}
          />
          {children}
        </div>
      </main>

      {/* Mobile Bottom Nav */}
      <nav className="md:hidden fixed bottom-0 left-0 right-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-lg border-t border-slate-200 dark:border-slate-800 flex justify-around items-center p-2 z-50 pb-safe transition-colors duration-300">
        <NavItem
          to="/"
          icon={<LayoutDashboard size={20} />}
          label={t("nav.dash")}
        />
        <NavItem
          to="/assets"
          icon={<Building2 size={20} />}
          label={t("nav.asset")}
        />
        <NavItem
          to="/funds"
          icon={<PiggyBank size={20} />}
          label={t("nav.funds")}
        />
        <NavItem
          to="/budget"
          icon={<Wallet size={20} />}
          label={t("budget.title")}
        />
        <NavItem
          to="/debt"
          icon={<ReceiptEuro size={20} />}
          label={t("nav.debt", "Rate")}
        />
        <NavItem
          to="/garage"
          icon={<Car size={20} />}
          label={t("nav.garage")}
        />
      </nav>
    </div>
  );
};

// --- Sidebar Components ---

const SidebarContent = ({
  onItemClick,
  onOpenConfig,
  onOpenStrategy,
}: {
  onItemClick?: () => void;
  onOpenConfig: (step?: number) => void;
  onOpenStrategy: () => void;
}) => {
  const {
    financials,
    activeYear,
    configuration,
    status,
    viewMonth,
    setViewMonth,
    switchLanguage,
    currentYearData,
  } = useFinance();
  const { t, i18n } = useTranslation();

  let totalNetWorth = 0;
  if (financials.assetBalances)
    Object.values(financials.assetBalances).forEach(
      (v: number) => (totalNetWorth += v)
    );
  if (financials.fundBalances)
    Object.values(financials.fundBalances).forEach(
      (v: number) => (totalNetWorth += v)
    );

  const monthlyProgress = calculateMonthlyProgress(
    financials,
    configuration,
    viewMonth
  );
  const annualProgress = calculateAnnualProgress(
    currentYearData,
    configuration
  );

  const monthNames = [
    "Gennaio",
    "Febbraio",
    "Marzo",
    "Aprile",
    "Maggio",
    "Giugno",
    "Luglio",
    "Agosto",
    "Settembre",
    "Ottobre",
    "Novembre",
    "Dicembre",
  ];
  const localizedMonthName =
    (t("common.month_names", { returnObjects: true }) as string[])?.[
    viewMonth
    ] || monthNames[viewMonth];

  const [monthSelectorOpen, setMonthSelectorOpen] = useState(false);
  const selectorRef = React.useRef<HTMLDivElement>(null);

  // Click outside handler
  React.useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (
        selectorRef.current &&
        !selectorRef.current.contains(event.target as Node)
      ) {
        setMonthSelectorOpen(false);
      }
    };
    if (monthSelectorOpen) {
      document.addEventListener("mousedown", handleClickOutside);
    }
    return () => {
      document.removeEventListener("mousedown", handleClickOutside);
    };
  }, [monthSelectorOpen]);

  const handlePrevMonth = () => setViewMonth(Math.max(0, viewMonth - 1));
  const handleNextMonth = () => setViewMonth(Math.min(11, viewMonth + 1));

  return (
    <div className="flex flex-col h-full p-4">
      {/* Logo Area */}
      <div className="hidden md:flex items-center justify-center md:justify-start pl-2">
        <VaultFlowLogo size={32} />
      </div>

      <div className="flex flex-col h-full p-4 space-y-6">
        {/* TEMPORAL CONTROL PANEL */}
        <div className="hidden md:block space-y-4">
          <div className="flex justify-between items-center">
            {status === StatementStatus.FINALIZED && (
              <Lock size={10} className="text-emerald-500" />
            )}
          </div>

          {/* Annual Progress */}
          <div className="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700/50">
            <div className="flex justify-between text-[10px] font-bold text-slate-400 mb-1">
              <span>
                {t("common.year")} {activeYear}
              </span>
              <span className="text-emerald-500">{annualProgress}%</span>
            </div>
            <div className="w-full h-1 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
              <div
                className="h-full bg-emerald-500 transition-all duration-700"
                style={{ width: `${annualProgress}%` }}
              ></div>
            </div>
          </div>

          {/* Month Switcher */}
          <div className="relative" ref={selectorRef}>
            <div className="flex items-center justify-between bg-slate-100 dark:bg-slate-800 rounded-lg p-1">
              <button
                onClick={handlePrevMonth}
                disabled={viewMonth === 0}
                className="p-1 text-slate-400 hover:text-slate-800 dark:hover:text-white disabled:opacity-30 transition-colors"
              >
                <ChevronLeft size={16} />
              </button>
              <button
                onClick={() => setMonthSelectorOpen(!monthSelectorOpen)}
                className="text-xs font-bold text-slate-700 dark:text-slate-200 flex-1 py-1 hover:bg-white dark:hover:bg-slate-700 rounded transition-colors select-none"
              >
                {localizedMonthName}
              </button>
              <button
                onClick={handleNextMonth}
                disabled={viewMonth === 11}
                className="p-1 text-slate-400 hover:text-slate-800 dark:hover:text-white disabled:opacity-30 transition-colors"
              >
                <ChevronRight size={16} />
              </button>
            </div>

            {/* Month Selector Dropdown */}
            {monthSelectorOpen && (
              <div className="absolute top-full left-0 right-0 mt-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl z-50 overflow-hidden animate-in fade-in zoom-in-95 duration-100 p-2 grid grid-cols-3 gap-1">
                {monthNames.map((_, idx) => {
                  const name =
                    (
                      t("common.month_names", {
                        returnObjects: true,
                      }) as string[]
                    )?.[idx]?.substring(0, 3) ||
                    monthNames[idx].substring(0, 3);
                  return (
                    <button
                      key={idx}
                      onClick={() => {
                        setViewMonth(idx);
                        setMonthSelectorOpen(false);
                      }}
                      className={`text-[10px] font-bold py-2 rounded-lg transition-all ${idx === viewMonth
                          ? "bg-emerald-500 text-white"
                          : "text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                        }`}
                    >
                      {name}
                    </button>
                  );
                })}
              </div>
            )}
          </div>

          {/* Monthly Completion Bar - Clickable for Strategy */}
          <div className="group cursor-pointer" onClick={onOpenStrategy}>
            <div className="flex justify-between text-[10px] text-slate-400 mb-1 group-hover:text-emerald-500 transition-colors">
              <span>{t("sidebar.monthly_progress")}</span>
              <span className="font-mono">{monthlyProgress}%</span>
            </div>
            <div className="w-full h-1.5 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
              <div
                className="h-full bg-gradient-to-r from-blue-500 to-emerald-500 transition-all duration-700 group-hover:from-emerald-400 group-hover:to-emerald-600"
                style={{ width: `${monthlyProgress}%` }}
              ></div>
            </div>
          </div>
        </div>

        {/* 2. Primary Navigation - GROUPED V3.0 */}
        <nav className="space-y-6 flex-1">
          {/* GROUP 1: OVERVIEW */}
          <div>
            <div className="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-600 px-3 mb-2">
              {t("sidebar.group_overview")}
            </div>
            <div className="space-y-1">
              <SidebarLink
                to="/"
                icon={<LayoutDashboard size={18} />}
                label={t("sidebar.dashboard")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/strategy"
                icon={<TrendingUp size={18} />}
                label={t("sidebar.strategy")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/analytics"
                icon={<Calculator size={18} />}
                label={t("analytics.title", "Analisi")}
                onClick={onItemClick}
              />
            </div>
          </div>

          {/* GROUP 2: FINANCE */}
          <div>
            <div className="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-600 px-3 mb-2">
              {t("sidebar.group_finance")}
            </div>
            <div className="space-y-1">
              <SidebarLink
                to="/transactions"
                icon={<Receipt size={18} />}
                label={t("transactions.title", "Transazioni")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/income"
                icon={<Banknote size={18} />}
                label={t("income.title", "Entrate")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/payslips"
                icon={<FileText size={18} />}
                label={t("payslips.title", "Buste Paga")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/budget"
                icon={<Wallet size={18} />}
                label={t("budget.title")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/debt"
                icon={<ReceiptEuro size={18} />}
                label={t("debt.title", "Gestioni Rate")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/tax"
                icon={<Building2 size={18} />}
                label={t("tax.title", "Tax Vault")}
                onClick={onItemClick}
              />
            </div>
          </div>

          {/* GROUP 3: ASSETS */}
          <div>
            <div className="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-600 px-3 mb-2">
              {t("sidebar.group_assets")}
            </div>
            <div className="space-y-1">
              <SidebarLink
                to="/assets"
                icon={<Coins size={18} />}
                label={t("sidebar.assets_accounts")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/funds"
                icon={<PiggyBank size={18} />}
                label={t("sidebar.funds_goals")}
                onClick={onItemClick}
              />
              <SidebarLink
                to="/garage"
                icon={<Car size={18} />}
                label={t("sidebar.garage_vault")}
                onClick={onItemClick}
              />
            </div>
          </div>

          {/* GROUP 4: SYSTEM */}
          <div>
            <div className="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-600 px-3 mb-2">
              {t("sidebar.group_system")}
            </div>
            <div className="space-y-1">
              <button
                onClick={() => {
                  if (onItemClick) onItemClick();
                  onOpenConfig();
                }}
                className="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors text-sm font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800/50"
              >
                <Settings size={18} />
                {t("sidebar.configuration")}
              </button>
            </div>
          </div>
        </nav>

        <div className="mt-auto pt-4 space-y-4">
          {/* Language Switcher */}
          <div className="flex justify-center gap-2">
            <button
              onClick={() => switchLanguage("it")}
              className={`text-xs px-2 py-1 rounded-lg transition-colors font-bold ${i18n.language === "it"
                  ? "bg-slate-200 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400"
                  : "text-slate-400 hover:text-slate-600 dark:hover:text-slate-300"
                }`}
            >
              IT
            </button>
            <span className="text-slate-300 dark:text-slate-700">|</span>
            <button
              onClick={() => switchLanguage("en")}
              className={`text-xs px-2 py-1 rounded-lg transition-colors font-bold ${i18n.language === "en"
                  ? "bg-slate-200 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400"
                  : "text-slate-400 hover:text-slate-600 dark:hover:text-slate-300"
                }`}
            >
              EN
            </button>
          </div>
          <AppFooter />
        </div>
      </div>
    </div>
  );
};

const SidebarLink = ({ to, icon, label, onClick }: any) => (
  <NavLink
    to={to}
    onClick={onClick}
    className={({ isActive }) =>
      `flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors text-sm font-medium ${isActive
        ? "bg-slate-200 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 border border-slate-300 dark:border-slate-700/50"
        : "text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800/50"
      }`
    }
  >
    {icon}
    {label}
  </NavLink>
);

const NavItem = ({ to, icon, label }: any) => (
  <NavLink
    to={to}
    className={({ isActive }) =>
      `flex flex-col items-center gap-1 p-2 rounded-xl transition-all ${isActive
        ? "text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20"
        : "text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800"
      }`
    }
  >
    {icon}
    <span className="text-[10px] font-medium">{label}</span>
  </NavLink>
);

const Header = ({
  onLogout,
  onSave,
  isDirty,
  onOpenNotifications,
  unreadCount,
  onOpenCloudSettings,
}: {
  onLogout: () => void;
  onSave: () => void;
  isDirty: boolean;
  onOpenNotifications: () => void;
  unreadCount: number;
  onOpenCloudSettings: () => void;
}) => {
  const {
    activeYear,
    availableYears,
    changeYear,
    createNewYear,
    deleteYear,
    finalizeYear,
    status,
  } = useFinance();
  const { status: syncStatus } = useSync();
  const [dropdownOpen, setDropdownOpen] = useState(false);
  const { t } = useTranslation();
  const { isPrivacyMode, togglePrivacy } = usePrivacy();
  const navigate = useNavigate();

  const getSyncIcon = () => {
    switch (syncStatus.state) {
      case "SYNCING":
        return <Loader2 size={16} className="animate-spin text-blue-500" />;
      case "ERROR":
        return (
          <div title={syncStatus.error || "Errore"}>
            <AlertIcon size={16} className="text-rose-500" />
          </div>
        );
      default:
        // Cloud icon
        return (
          <Cloud size={16} className="text-slate-400 dark:text-slate-500" />
        );
    }
  };

  const handleYearChange = (year: number) => {
    changeYear(year);
    setDropdownOpen(false);
  };

  const handleCreateNextYear = () => {
    const nextYear = activeYear + 1;
    createNewYear(nextYear);
    setDropdownOpen(false);
  };

  const handleDelete = () => {
    deleteYear(activeYear);
    setDropdownOpen(false);
  };

  const handleFinalize = () => {
    finalizeYear(activeYear);
    setDropdownOpen(false);
  };

  // ... existing code ...

  return (
    <header className="hidden md:flex items-center justify-between">
      <div className="flex items-center gap-4">
        <div className="flex items-center gap-3">
          <h2 className="text-2xl font-bold text-slate-800 dark:text-white">
            {t("sidebar.active_statement")}
          </h2>
          <div
            className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border ${status === StatementStatus.FINALIZED
                ? "bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20"
                : status === StatementStatus.CONFIGURED
                  ? "bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20"
                  : "bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-300 dark:border-slate-700"
              }`}
          >
            {status}
          </div>

          {/* Sync Status Indicator */}
          <div
            className="ml-2 p-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm cursor-pointer hover:border-blue-300 transition-colors"
            title="Stato Cloud - Clicca per Configurare"
            onClick={onOpenCloudSettings}
          >
            {getSyncIcon()}
          </div>
        </div>

        {/* Year Selector Dropdown */}
        <div className="flex-1 md:flex-none flex items-center gap-2">
          <Dropdown
            trigger={
              <div className="flex items-center gap-2 text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors bg-white/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 px-3 py-1.5 rounded-xl border border-transparent hover:border-slate-200 dark:hover:border-slate-700 cursor-pointer">
                <Calendar size={16} />
                <span className="font-semibold">{activeYear}</span>
                <ChevronDown size={14} />
              </div>
            }
            width="w-32"
            align="left"
          >
            <div className="p-1">
              {availableYears.map((y) => (
                <button
                  key={y}
                  onClick={() => handleYearChange(y)}
                  className={`w-full text-left px-3 py-2 text-sm rounded-lg transition-colors flex items-center justify-between ${activeYear === y
                      ? "bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 font-bold"
                      : "text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800"
                    }`}
                >
                  {y}
                  {activeYear === y && (
                    <div className="w-1.5 h-1.5 rounded-full bg-blue-600 dark:bg-blue-400" />
                  )}
                </button>
              ))}
              <div className="h-px bg-slate-100 dark:bg-slate-800 my-1" />
              <button
                onClick={handleCreateNextYear}
                className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors"
              >
                <Plus size={14} />
                {t("header.new_year", { year: activeYear + 1 })}
              </button>
              <button
                onClick={handleFinalize}
                disabled={status === StatementStatus.FINALIZED}
                className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors disabled:opacity-50"
              >
                <Lock size={14} />
                {t("header.finalize_year")}
              </button>
              <button
                onClick={handleDelete}
                className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-colors"
              >
                <Trash2 size={14} />
                {t("header.delete_statement")}
              </button>
            </div>
          </Dropdown>
        </div>
      </div>

      <div className="flex items-center gap-4">
        <div className="flex items-center gap-2">
          <ThemeToggle />

          <PrivacyToggle />

          {/* Home Button */}
          <button
            onClick={() => navigate('/')}
            className="bg-white dark:bg-slate-900 p-2 rounded-full border border-slate-200 dark:border-slate-800 hover:text-slate-900 dark:hover:text-white text-slate-500 dark:text-slate-400 transition-colors duration-300"
            title={t('nav.home', 'Home')}
          >
            <Home size={18} />
          </button>

          <div className="relative">
            <button
              onClick={onOpenNotifications}
              className="bg-white dark:bg-slate-900 p-2 rounded-full border border-slate-200 dark:border-slate-800 hover:text-slate-900 dark:hover:text-white text-slate-500 dark:text-slate-400 transition-colors duration-300 relative"
            >
              <Bell size={18} />
              {unreadCount > 0 && (
                <span className="absolute top-0 right-0 w-2.5 h-2.5 bg-rose-500 border border-white dark:border-slate-900 rounded-full"></span>
              )}
            </button>
          </div>

          <div className="h-8 w-px bg-slate-200 dark:bg-slate-800 mx-1"></div>

          {/* SAVE & LOGOUT BUTTONS */}
          <button
            onClick={onSave}
            disabled={!isDirty}
            className="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-200 dark:disabled:bg-slate-800 text-white disabled:text-slate-400 px-3 py-2 rounded-lg transition-all text-xs font-bold disabled:cursor-not-allowed"
            title={t("header.save")}
          >
            <Save size={14} />
            {t("header.save")}
          </button>

          <button
            onClick={onLogout}
            className="flex items-center gap-2 bg-rose-100 dark:bg-rose-900/30 hover:bg-rose-200 dark:hover:bg-rose-900/50 text-rose-600 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 px-3 py-2 rounded-lg transition-all text-xs font-bold border border-rose-200 dark:border-rose-800/50 relative"
            title={t("header.end_session")}
          >
            <LogOut size={14} />
            {t("header.exit")}
            {isDirty && (
              <span className="absolute -top-1 -right-1 w-2.5 h-2.5 bg-orange-500 rounded-full border-2 border-white dark:border-slate-900 animate-pulse"></span>
            )}
          </button>
        </div>
      </div>
    </header>
  );
};

export default Layout;
