"use client";

import React from "react";
import { Cloud, Smartphone, AlertTriangle } from "lucide-react";
import { useTranslation } from "react-i18next";
import { useSync } from "@/context/SyncContext";
import { Button } from "@/core/ui";

export const ConflictResolverModal: React.FC = () => {
  const { t } = useTranslation();
  const { conflict, resolveConflict } = useSync();

  if (!conflict) return null;

  return (
    <div className="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden animate-in zoom-in-95 duration-200">
        <div className="p-6 text-center border-b border-slate-100 dark:border-slate-800">
          <div className="w-16 h-16 bg-amber-100 dark:bg-amber-900/30 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-4">
            <AlertTriangle size={32} />
          </div>
          <h2 className="text-xl font-bold text-slate-900 dark:text-white">
            Conflitto di Sincronizzazione
          </h2>
          <p className="text-sm text-slate-500 mt-2">
            Abbiamo rilevato delle differenze tra i dati su questo dispositivo e
            quelli salvati nel cloud. Quale versione vuoi mantenere?
          </p>
        </div>

        <div className="p-6 grid grid-cols-2 gap-4">
          {/* LOCAL */}
          <div
            className="p-4 rounded-xl border-2 border-slate-200 dark:border-slate-700 hover:border-blue-500 cursor-pointer transition-all"
            onClick={() => resolveConflict("LOCAL")}
          >
            <div className="flex flex-col items-center gap-2 mb-3">
              <Smartphone size={24} className="text-slate-500" />
              <span className="font-bold text-slate-700 dark:text-slate-200">
                Locale (Dispositivo)
              </span>
            </div>
            <p className="text-xs text-center text-slate-500">
              Ultima modifica: <br />
              <span className="font-mono font-bold text-slate-800 dark:text-slate-100">
                {new Date(conflict.localValues.timestamp).toLocaleString()}
              </span>
            </p>
            <Button className="mt-4 w-full" variant="secondary" size="sm">
              Mantieni Locale
            </Button>
          </div>

          {/* CLOUD */}
          <div
            className="p-4 rounded-xl border-2 border-slate-200 dark:border-slate-700 hover:border-blue-500 cursor-pointer transition-all"
            onClick={() => resolveConflict("CLOUD")}
          >
            <div className="flex flex-col items-center gap-2 mb-3">
              <Cloud size={24} className="text-blue-500" />
              <span className="font-bold text-slate-700 dark:text-slate-200">
                Cloud (Drive)
              </span>
            </div>
            <p className="text-xs text-center text-slate-500">
              Ultima modifica: <br />
              <span className="font-mono font-bold text-slate-800 dark:text-slate-100">
                {new Date(conflict.cloudValues.timestamp).toLocaleString()}
              </span>
            </p>
            <Button className="mt-4 w-full" variant="secondary" size="sm">
              Scarica dal Cloud
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
};
