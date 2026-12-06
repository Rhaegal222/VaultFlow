"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Cloud, Loader2, Check, AlertTriangle } from "lucide-react";
import { useSync } from "@/context/SyncContext";
import { Button, Input, Card } from "@/core/ui";

export const StepCloud: React.FC = () => {
  const { t } = useTranslation();
  const { status, user, config, connect, disconnect } = useSync();
  const [clientIdInput, setClientIdInput] = useState(config.clientId || "");

  const handleConnect = async () => {
    if (!clientIdInput) return;
    await connect(clientIdInput);
  };

  const isConnected = !!user;

  return (
    <div className="space-y-6 max-w-2xl mx-auto animate-in fade-in duration-500">
      <div className="text-center space-y-2 mb-8">
        <div className="w-16 h-16 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center mx-auto text-blue-600 dark:text-blue-400 mb-4">
          <Cloud size={32} />
        </div>
        <h2 className="text-2xl font-bold text-slate-900 dark:text-white">
          {t("config.cloud.title", "Sincronizzazione Cloud")}
        </h2>
        <p className="text-slate-500 dark:text-slate-400 max-w-md mx-auto">
          {t(
            "config.cloud.subtitle",
            "Configura Google Drive per salvare i tuoi dati in sicurezza e sincronizzarli tra dispositivi."
          )}
        </p>
      </div>

      <Card className="p-6">
        {isConnected ? (
          <div className="text-center space-y-4">
            <div className="w-16 h-16 bg-emerald-100 dark:bg-emerald-900/30 rounded-full flex items-center justify-center mx-auto text-emerald-600 dark:text-emerald-400">
              <Check size={32} />
            </div>
            <div>
              <h3 className="font-bold text-lg text-slate-900 dark:text-white">
                {t("config.cloud.connected_title", "Account Collegato")}
              </h3>
              <p className="text-slate-500">{user?.email}</p>
            </div>
            <Button
              variant="ghost"
              onClick={disconnect}
              className="text-rose-500"
            >
              {t("config.cloud.disconnect", "Disconnetti")}
            </Button>
          </div>
        ) : (
          <div className="space-y-4">
            <div className="bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800 p-4 rounded-xl flex gap-3 text-sm text-amber-800 dark:text-amber-200">
              <AlertTriangle className="shrink-0" size={20} />
              <p>
                {t(
                  "config.cloud.warning_client_id",
                  "È necessario un Client ID per connettersi. I dati rimangono privati nel tuo Drive."
                )}
              </p>
            </div>

            <div className="space-y-2">
              <label className="text-sm font-bold text-slate-700 dark:text-slate-300">
                Google Client ID
              </label>
              <div className="flex gap-2">
                <Input
                  value={clientIdInput}
                  onChange={(e) => setClientIdInput(e.target.value)}
                  placeholder="...apps.googleusercontent.com"
                  className="flex-1"
                />
                <Button onClick={handleConnect} disabled={!clientIdInput}>
                  {t("config.cloud.connect_btn", "Connetti")}
                </Button>
              </div>
            </div>
          </div>
        )}
      </Card>

      <p className="text-xs text-center text-slate-400 mt-8">
        {t(
          "config.cloud.skip_hint",
          "Puoi configurare la sincronizzazione anche in seguito dal menu in alto."
        )}
      </p>
    </div>
  );
};
