"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  Cloud,
  Loader2,
  AlertTriangle,
  LogOut,
  RefreshCw,
  X,
  CheckCircle2,
} from "lucide-react";
import { useSync } from "@/context/SyncContext";
import { Button, Input, ModalLayout } from "@/core/ui";

interface CloudConnectModalProps {
  isOpen: boolean;
  onClose: () => void;
}

const CloudConnectModal: React.FC<CloudConnectModalProps> = ({
  isOpen,
  onClose,
}) => {
  const { t } = useTranslation();
  const { status, user, config, connect, disconnect, sync, updateConfig } =
    useSync();
  const [clientIdInput, setClientIdInput] = useState(config.clientId || "");

  if (!isOpen) return null;

  const handleConnect = async () => {
    if (!clientIdInput) return;
    await connect(clientIdInput);
  };

  const isConnected = !!user;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in">
      <div className="bg-white dark:bg-slate-900 w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        {/* Header */}
        <div className="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-950">
          <div className="flex items-center gap-2">
            <Cloud className="text-blue-500" size={20} />
            <h2 className="font-bold text-lg text-slate-800 dark:text-white">
              {t("cloud.modal_title", "Cloud Sync")}
            </h2>
          </div>
          <button
            onClick={onClose}
            className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
          >
            <X size={20} />
          </button>
        </div>

        {/* Content */}
        <div className="p-6 space-y-6">
          {/* Status Banner */}
          <div
            className={`p-4 rounded-xl flex items-center gap-3 ${
              status.state === "ERROR"
                ? "bg-rose-50 dark:bg-rose-900/20 text-rose-700 dark:text-rose-300"
                : status.state === "SYNCING"
                ? "bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300"
                : isConnected
                ? "bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300"
                : "bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400"
            }`}
          >
            {status.state === "SYNCING" ? (
              <Loader2 size={20} className="animate-spin" />
            ) : status.state === "ERROR" ? (
              <AlertTriangle size={20} />
            ) : isConnected ? (
              <CheckCircle2 size={20} />
            ) : (
              <Cloud size={20} />
            )}
            <div className="flex-1">
              <p className="font-bold text-sm">
                {status.state === "SYNCING"
                  ? t("cloud.status_syncing", "Sincronizzazione in corso...")
                  : status.state === "ERROR"
                  ? t("cloud.status_error", "Errore di Sincronizzazione")
                  : isConnected
                  ? t("cloud.status_connected", "Connesso a Google Drive")
                  : t("cloud.status_disconnected", "Disconnesso")}
              </p>
              {status.error && (
                <p className="text-xs opacity-80 mt-1">{status.error}</p>
              )}
            </div>
          </div>

          {isConnected ? (
            <div className="space-y-6">
              {/* User Info */}
              <div className="flex items-center justify-between bg-slate-50 dark:bg-slate-800/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700">
                <div className="flex items-center gap-3">
                  {user?.picture ? (
                    <img
                      src={user.picture}
                      alt={user.name}
                      className="w-10 h-10 rounded-full"
                    />
                  ) : (
                    <div className="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">
                      {user?.name?.[0]}
                    </div>
                  )}
                  <div>
                    <p className="font-bold text-sm text-slate-900 dark:text-white">
                      {user?.name}
                    </p>
                    <p className="text-xs text-slate-500">{user?.email}</p>
                  </div>
                </div>
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={disconnect}
                  className="text-rose-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/20"
                >
                  <LogOut size={16} />
                </Button>
              </div>

              {/* Actions */}
              <div className="grid grid-cols-2 gap-3">
                <Button
                  onClick={() => sync()}
                  disabled={status.state === "SYNCING"}
                  className="w-full flex items-center justify-center gap-2"
                >
                  <RefreshCw
                    size={16}
                    className={status.state === "SYNCING" ? "animate-spin" : ""}
                  />
                  {t("cloud.action_sync", "Sincronizza")}
                </Button>

                <div
                  className={`border border-slate-200 dark:border-slate-700 rounded-xl flex items-center justify-between px-3 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors ${
                    config.autoSync
                      ? "border-emerald-500 dark:border-emerald-500 ring-1 ring-emerald-500/20"
                      : ""
                  }`}
                  onClick={() => updateConfig({ autoSync: !config.autoSync })}
                >
                  <span className="text-xs font-bold text-slate-600 dark:text-slate-300">
                    Auto-Sync
                  </span>
                  <div
                    className={`w-8 h-4 rounded-full transition-colors relative ${
                      config.autoSync
                        ? "bg-emerald-500"
                        : "bg-slate-300 dark:bg-slate-600"
                    }`}
                  >
                    <div
                      className={`absolute top-0.5 left-0.5 w-3 h-3 bg-white rounded-full transition-transform ${
                        config.autoSync ? "translate-x-4" : "translate-x-0"
                      }`}
                    />
                  </div>
                </div>
              </div>

              <p className="text-xs text-center text-slate-400">
                {t("cloud.last_sync", "Ultima sincronizzazione")}:{" "}
                {status.lastSyncTime
                  ? new Date(status.lastSyncTime).toLocaleString()
                  : "--"}
              </p>
            </div>
          ) : (
            <div className="space-y-4">
              <p className="text-sm text-slate-600 dark:text-slate-400 text-center">
                {t(
                  "cloud.connect_desc",
                  "Inserisci il tuo Google Client ID per abilitare la sincronizzazione."
                )}
              </p>
              <div className="space-y-2">
                <Input
                  placeholder="123...apps.googleusercontent.com"
                  value={clientIdInput}
                  onChange={(e) => setClientIdInput(e.target.value)}
                />
                <Button
                  onClick={handleConnect}
                  disabled={!clientIdInput}
                  className="w-full"
                >
                  {t("cloud.connect_btn", "Connetti Google Drive")}
                </Button>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default CloudConnectModal;
