"use client";

import React, { useRef, useState } from "react";
import { useNavigate } from "@/core/routing";
import { useFinance } from "@/context/FinanceContext";
import { ProtocolData } from "@/types";
import {
  ShieldCheck,
  Upload,
  FileJson,
  Play,
  AlertTriangle,
  Lock,
  Info,
  Home,
} from "lucide-react";
import ThemeToggle from "@/components/ThemeToggle";
import { AppFooter } from "@/core/ui";
import { VaultFlowLogo, VaultFlowIcon } from "@/components/icons/BrandIcons";
import { FaGoogleDrive } from "react-icons/fa";
import { useTranslation } from "react-i18next";
import PasswordModal from "@/components/modals/PasswordModal";
import { isEncryptedVaultFile, decryptData } from "@/services/cryptoService";

import { useSync } from "@/context/SyncContext";

const LandingGate = () => {
  const { startSession, loadSession, addNotification } = useFinance();
  const { loadFromCloud, config } = useSync();
  const fileInputRef = useRef<HTMLInputElement>(null);
  const [error, setError] = useState<string | null>(null);
  const [isDragging, setIsDragging] = useState(false);
  const [legacyWarning, setLegacyWarning] = useState(false);
  const { t } = useTranslation();
  const navigate = useNavigate();

  // Password modal state
  const [passwordModalOpen, setPasswordModalOpen] = useState(false);
  const [pendingFileContent, setPendingFileContent] = useState<string | null>(
    null
  );
  const [passwordError, setPasswordError] = useState<string | null>(null);
  const [isDecrypting, setIsDecrypting] = useState(false);

  // Cloud Login State
  const [isCloudLoading, setIsCloudLoading] = useState(false);
  const [showClientIdInput, setShowClientIdInput] = useState(false);
  const [clientIdInput, setClientIdInput] = useState("");

  const handleCloudLogin = async (clientIdToUse?: string) => {
    const cid = clientIdToUse || config.clientId;

    if (!cid) {
      setShowClientIdInput(true);
      return;
    }

    setIsCloudLoading(true);
    setError(null);
    try {
      const success = await loadFromCloud(cid);
      if (!success) {
        // Connected but no file found
        // Maybe ask to create new? For now just show error.
        setError(t("landing.error_no_drive_file"));
      }
    } catch (e) {
      console.error(e);
      setError(t("landing.error_drive_login"));
    } finally {
      setIsCloudLoading(false);
    }
  };

  const processFile = (file: File) => {
    // ... existing ...
    setError(null);
    setLegacyWarning(false);
    if (!file) return;

    // Accept only .vaultflow
    if (!file.name.endsWith(".vaultflow")) {
      setError(t("landing.error_json"));
      return;
    }

    const reader = new FileReader();
    reader.onload = async (event) => {
      try {
        const content = event.target?.result as string;

        // Check if encrypted
        if (isEncryptedVaultFile(content)) {
          // Store content and open password modal
          setPendingFileContent(content);
          setPasswordError(null);
          setPasswordModalOpen(true);
        } else {
          // Legacy JSON file
          const json = JSON.parse(content);

          // Basic Validation
          if (!json.meta || !json.yearsData) {
            throw new Error(t("landing.error_meta"));
          }

          // Show legacy warning
          setLegacyWarning(true);
          loadSession(json as ProtocolData);
        }
      } catch (err) {
        console.error(err);
        setError(t("landing.error_json"));
      }
    };
    reader.readAsText(file);
  };

  // ... (handlePasswordConfirm, handlers) ...
  const handlePasswordConfirm = async (password: string) => {
    if (!pendingFileContent) return;

    setIsDecrypting(true);
    setPasswordError(null);

    try {
      const result = await decryptData(pendingFileContent, password);

      if (result.success && result.data) {
        const json = result.data as ProtocolData;

        // Validate structure
        if (!json.meta || !json.yearsData) {
          throw new Error(t("landing.error_meta"));
        }

        setPasswordModalOpen(false);
        setPendingFileContent(null);
        loadSession(json);
      } else {
        if (result.error === "WRONG_PASSWORD") {
          setPasswordError(t("crypto.error_wrong_password"));
        } else {
          setPasswordError(t("crypto.error_decryption_failed"));
        }
      }
    } catch (err) {
      console.error("Decryption error:", err);
      setPasswordError(t("crypto.error_decryption_failed"));
    } finally {
      setIsDecrypting(false);
    }
  };

  const handleFileUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (file) processFile(file);
  };

  const handleDragOver = (e: React.DragEvent) => {
    e.preventDefault();
    setIsDragging(true);
  };

  const handleDragLeave = (e: React.DragEvent) => {
    e.preventDefault();
    setIsDragging(false);
  };

  const handleDrop = (e: React.DragEvent) => {
    e.preventDefault();
    setIsDragging(false);
    const file = e.dataTransfer.files?.[0];
    if (file) processFile(file);
  };

  return (
    <>
      <PasswordModal
        isOpen={passwordModalOpen}
        onClose={() => {
          setPasswordModalOpen(false);
          setPendingFileContent(null);
          setPasswordError(null);
        }}
        onConfirm={handlePasswordConfirm}
        mode="DECRYPT"
        error={passwordError}
        isLoading={isDecrypting}
      />

      {/* Client ID Modal Temporary */}
      {showClientIdInput && (
        <div className="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in">
          <div className="bg-white dark:bg-slate-900 p-6 rounded-2xl w-full max-w-sm border border-slate-200 dark:border-slate-800 shadow-2xl">
            <h3 className="text-lg font-bold mb-4 dark:text-white">
              {t("landing.client_id_title")}
            </h3>
            <p className="text-sm text-slate-500 mb-4">
              {t("landing.client_id_desc")}
            </p>
            <input
              type="text"
              value={clientIdInput}
              onChange={(e) => setClientIdInput(e.target.value)}
              className="w-full text-base border border-slate-300 dark:border-slate-700 rounded-lg p-2.5 bg-transparent dark:text-white mb-4"
              placeholder={t("landing.client_id_placeholder")}
            />
            <div className="flex justify-end gap-2">
              <button
                onClick={() => setShowClientIdInput(false)}
                className="px-4 py-2 text-sm text-slate-500 hover:text-slate-900 dark:hover:text-white"
              >
                {t("common.cancel")}
              </button>
              <button
                onClick={() => {
                  setShowClientIdInput(false);
                  handleCloudLogin(clientIdInput);
                }}
                disabled={!clientIdInput}
                className="px-4 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-500 disabled:opacity-50"
              >
                {t("common.confirm")}
              </button>
            </div>
          </div>
        </div>
      )}

      <div className="min-h-screen bg-slate-50 dark:bg-slate-950 flex flex-col items-center justify-center p-4 py-20 md:py-32 transition-colors duration-300">
        <div className="absolute top-4 left-4">
          <button
            onClick={() => navigate('/')}
            className="bg-white dark:bg-slate-900 p-2 rounded-full border border-slate-200 dark:border-slate-800 hover:text-slate-900 dark:hover:text-white text-slate-500 dark:text-slate-400 transition-colors duration-300 shadow-sm"
            title="Home"
          >
            <Home size={18} />
          </button>
        </div>

        <div className="absolute top-4 right-4 flex items-center gap-3">
          <button
            onClick={() => navigate('/login')}
            className="px-4 py-2 text-sm font-bold text-slate-600 dark:text-slate-300 hover:text-emerald-500 dark:hover:text-emerald-400 transition-colors"
          >
            {t("auth.login.submit_btn")}
          </button>
          <ThemeToggle />
        </div>

        <div className="max-w-2xl w-full text-center space-y-12">
          <div className="space-y-4 animate-in fade-in slide-in-from-bottom-8 duration-700 flex flex-col items-center">
            <VaultFlowIcon size={120} className="drop-shadow-2xl" />
            <h1 className="text-4xl md:text-6xl font-black text-slate-900 dark:text-white tracking-tight">
              {t("landing.title")}
            </h1>
            <p className="text-slate-600 dark:text-slate-400 text-lg md:text-xl max-w-lg mx-auto leading-relaxed whitespace-pre-line px-4">
              {t("landing.subtitle")}
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 w-full animate-in fade-in slide-in-from-bottom-8 duration-700 delay-150">
            {/* OPTION A: UPLOAD */}
            <div
              onDragOver={handleDragOver}
              onDragLeave={handleDragLeave}
              onDrop={handleDrop}
              className={`group relative bg-white dark:bg-slate-900 border-2 p-8 rounded-3xl shadow-xl transition-all duration-300 flex flex-col ${isDragging
                ? "border-emerald-500 bg-emerald-50/50 dark:bg-emerald-900/10 scale-[1.02] shadow-emerald-500/20"
                : "border-slate-200 dark:border-slate-800 hover:shadow-2xl hover:border-emerald-500/50 dark:hover:border-emerald-500/50"
                }`}
            >
              <div className="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-slate-100 dark:bg-slate-800 p-3 rounded-full border border-slate-200 dark:border-slate-700">
                <Upload
                  className={`${isDragging
                    ? "text-emerald-400 animate-bounce"
                    : "text-emerald-500"
                    } w-6 h-6 transition-all`}
                />
              </div>

              <h3 className="text-xl font-bold text-slate-800 dark:text-white mt-4 mb-2">
                {t("landing.upload_title")}
              </h3>
              <div className="flex-1 space-y-2">
                <p className="text-sm text-slate-500 dark:text-slate-400">
                  {t("landing.upload_desc")}
                </p>
              </div>

              <input
                type="file"
                accept=".vaultflow"
                ref={fileInputRef}
                className="hidden"
                onChange={handleFileUpload}
              />

              <button
                onClick={() => fileInputRef.current?.click()}
                className="w-full py-4 mt-6 bg-slate-50 dark:bg-slate-800 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 text-slate-700 dark:text-slate-200 hover:text-emerald-600 dark:hover:text-emerald-400 font-bold rounded-xl border border-dashed border-slate-300 dark:border-slate-700 hover:border-emerald-500 transition-all flex items-center justify-center gap-2 group-hover:scale-[1.02]"
              >
                <FileJson size={20} /> {t("landing.upload_btn")}
              </button>

              {/* Login with Drive Button */}
              <button
                onClick={() => handleCloudLogin()}
                disabled={isCloudLoading}
                className="w-full py-3 mt-3 bg-blue-50 dark:bg-blue-900/10 hover:bg-blue-100 dark:hover:bg-blue-900/20 text-blue-700 dark:text-blue-300 font-bold rounded-xl border border-transparent hover:border-blue-300 transition-all flex items-center justify-center gap-2"
              >
                {isCloudLoading ? (
                  <div className="w-5 h-5 border-2 border-current border-t-transparent rounded-full animate-spin" />
                ) : (
                  <FaGoogleDrive size={20} />
                )}{" "}
                {/* Fake Drive Icon */}
                {t("landing.drive_login")}
              </button>

              <p className="mt-4 text-[10px] uppercase tracking-widest text-slate-400 dark:text-slate-500 font-semibold opacity-60 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1">
                <Lock size={10} /> .vaultflow
              </p>
              {error && (
                <div className="mt-4 p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-lg flex items-start gap-2 text-left">
                  <AlertTriangle className="text-rose-500 shrink-0 w-4 h-4 mt-0.5" />
                  <p className="text-xs text-rose-600 dark:text-rose-400">
                    {error}
                  </p>
                </div>
              )}
            </div>

            {/* OPTION B: NEW */}
            {/* OPTION B: NEW */}
            <div className="group relative bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-3xl shadow-xl hover:shadow-2xl hover:border-cyan-500/50 dark:hover:border-cyan-500/50 transition-all duration-300 flex flex-col">
              <div className="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-slate-100 dark:bg-slate-800 p-3 rounded-full border border-slate-200 dark:border-slate-700">
                <Play className="text-cyan-500 w-6 h-6 ml-1" />
              </div>

              <h3 className="text-xl font-bold text-slate-800 dark:text-white mt-4 mb-2">
                {t("landing.new_title")}
              </h3>
              <p className="text-sm text-slate-500 dark:text-slate-400 flex-1">
                {t("landing.new_desc")}
              </p>

              <div className="mt-6 flex flex-col gap-3">
                <button
                  onClick={() => navigate('/register')}
                  className="w-full py-4 bg-slate-900 dark:bg-white text-white dark:text-slate-900 hover:opacity-90 font-bold rounded-xl shadow-lg shadow-slate-900/20 transition-all flex items-center justify-center gap-2 group-hover:scale-[1.02]"
                >
                  {t("auth.register.submit_btn")} <Play size={16} />
                </button>

                <button
                  onClick={startSession}
                  className="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-500 dark:hover:text-slate-300 transition-colors uppercase tracking-wider"
                >
                  {t("auth.login.guest_link")}
                </button>
              </div>
            </div>
          </div>

          <div className="animate-in fade-in duration-700 delay-300">
            <AppFooter variant="detailed" />
          </div>
        </div>
      </div>
    </>
  );
};

export default LandingGate;
