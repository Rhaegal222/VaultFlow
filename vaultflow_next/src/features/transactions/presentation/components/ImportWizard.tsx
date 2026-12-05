"use client";

import React, { useState, useCallback } from "react";
import { useTranslation } from "react-i18next";
import { useDropzone } from "react-dropzone";
import {
  Upload,
  FileText,
  CheckCircle2,
  AlertCircle,
  Building2,
  ChevronRight,
  Loader2,
  ArrowLeftRight,
} from "lucide-react";
import { Button, Select } from "@/core/ui";
import { ITALIAN_BANKS, getBankProfile } from "../../application/bankProfiles";
import {
  parseCSV,
  detectBankProfile,
  validateCSV,
} from "../../application/importService";
import {
  detectTransferMatches,
  applyTransferMatches,
  TransferMatch,
} from "../../application/transferMatching";
import { Transaction, BankProfile } from "../../domain/types";

interface ImportWizardProps {
  isOpen: boolean;
  onClose: () => void;
  targetAssetId: string;
  onImport: (transactions: Transaction[]) => void;
  existingTransactions?: Transaction[];
}

type WizardStep = "bank" | "upload" | "preview" | "complete";

const ImportWizard: React.FC<ImportWizardProps> = ({
  isOpen,
  onClose,
  targetAssetId,
  onImport,
  existingTransactions = [],
}) => {
  const { t } = useTranslation();
  const [step, setStep] = useState<WizardStep>("bank");
  const [selectedBankId, setSelectedBankId] = useState<string>("");
  const [file, setFile] = useState<File | null>(null);
  const [parsing, setParsing] = useState(false);
  const [parsedTransactions, setParsedTransactions] = useState<Transaction[]>(
    []
  );
  const [parseErrors, setParseErrors] = useState<string[]>([]);
  const [importedCount, setImportedCount] = useState(0);
  const [duplicatesSkipped, setDuplicatesSkipped] = useState(0);
  const [transferMatches, setTransferMatches] = useState<TransferMatch[]>([]);

  // Reset state when closed
  const handleClose = () => {
    setStep("bank");
    setSelectedBankId("");
    setFile(null);
    setParsedTransactions([]);
    setParseErrors([]);
    setDuplicatesSkipped(0);
    setTransferMatches([]);
    onClose();
  };

  // Handle file drop
  const onDrop = useCallback(
    async (acceptedFiles: File[]) => {
      const csvFile = acceptedFiles[0];
      if (!csvFile) return;

      setFile(csvFile);
      setParsing(true);
      setParseErrors([]);
      setDuplicatesSkipped(0);

      try {
        const content = await csvFile.text();
        const validation = validateCSV(content);

        if (!validation.valid) {
          setParseErrors([validation.error || "File non valido"]);
          setParsing(false);
          return;
        }

        // Auto-detect bank if not selected
        let bankId = selectedBankId;
        if (!bankId) {
          const detected = detectBankProfile(content, ITALIAN_BANKS);
          if (detected) {
            bankId = detected.id;
            setSelectedBankId(bankId);
          } else {
            setParseErrors([
              "Impossibile rilevare la banca. Selezionala manualmente.",
            ]);
            setParsing(false);
            return;
          }
        }

        // Parse CSV
        const result = parseCSV(
          content,
          bankId,
          targetAssetId,
          existingTransactions
        );

        setDuplicatesSkipped(result.duplicatesSkipped || 0);

        if (
          result.success ||
          (result.transactions.length === 0 && result.duplicatesSkipped > 0)
        ) {
          setParsedTransactions(result.transactions);
          setTransferMatches(
            detectTransferMatches(result.transactions, existingTransactions)
          );
          setStep("preview");
        } else {
          setParseErrors(result.errors);
        }
      } catch (error) {
        setParseErrors([`Errore lettura file: ${error}`]);
      }

      setParsing(false);
    },
    [selectedBankId, targetAssetId, existingTransactions]
  );

  // ... rest of hook usage ...
  const { getRootProps, getInputProps, isDragActive } = useDropzone({
    onDrop,
    accept: { "text/csv": [".csv"] },
    multiple: false,
  });

  // Handle import
  const handleImport = () => {
    const finalTransactions =
      transferMatches.length > 0
        ? applyTransferMatches(parsedTransactions, transferMatches)
        : parsedTransactions;
    onImport(finalTransactions);
    setImportedCount(finalTransactions.length);
    setStep("complete");
  };

  // Bank selection options
  const bankOptions = ITALIAN_BANKS.map((bank) => ({
    value: bank.id,
    label: bank.name,
  }));

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 w-full max-w-2xl rounded-2xl overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-800">
        {/* Header - omitted for brevity in search replacement but context preserved via ranges */}
        <div className="p-6 border-b border-slate-200 dark:border-slate-800 bg-gradient-to-r from-blue-500 to-indigo-600">
          <h2 className="text-xl font-bold text-white flex items-center gap-2">
            <Upload size={24} />
            {t("transactions.wizard.title", "Importa Transazioni")}
          </h2>
          <p className="text-blue-100 text-sm mt-1">
            {step === "bank" && t("transactions.wizard.step1_desc")}
            {step === "upload" && t("transactions.wizard.step2_desc")}
            {step === "preview" && t("transactions.wizard.step3_desc")}
            {step === "complete" && t("transactions.wizard.step4_desc")}
          </p>
        </div>

        {/* Step Indicator - omitted */}
        <div className="flex border-b border-slate-200 dark:border-slate-800">
          {["bank", "upload", "preview", "complete"].map((s, idx) => (
            <div
              key={s}
              className={`flex-1 py-3 text-center text-xs font-bold uppercase tracking-wider ${
                s === step
                  ? "bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400"
                  : "text-slate-400"
              }`}
            >
              {idx + 1}. {s.charAt(0).toUpperCase() + s.slice(1)}
            </div>
          ))}
        </div>

        {/* Content */}
        <div className="p-6 min-h-[300px]">
          {/* Step 1 & 2 omitted */}
          {/* We only need to patch Preview Step rendering */}
          {step === "bank" && (
            <div className="space-y-6">
              <div className="grid grid-cols-3 gap-3">
                {ITALIAN_BANKS.map((bank) => (
                  <button
                    key={bank.id}
                    onClick={() => setSelectedBankId(bank.id)}
                    className={`p-4 rounded-xl border-2 transition-all text-center ${
                      selectedBankId === bank.id
                        ? "border-blue-500 bg-blue-50 dark:bg-blue-900/20"
                        : "border-slate-200 dark:border-slate-700 hover:border-blue-300"
                    }`}
                  >
                    <Building2
                      size={24}
                      className={`mx-auto mb-2 ${
                        selectedBankId === bank.id
                          ? "text-blue-500"
                          : "text-slate-400"
                      }`}
                    />
                    <span className="text-sm font-medium text-slate-700 dark:text-slate-300">
                      {bank.name}
                    </span>
                  </button>
                ))}
              </div>
            </div>
          )}

          {step === "upload" && (
            <div className="space-y-4">
              <div
                {...getRootProps()}
                className={`border-2 border-dashed rounded-2xl p-12 text-center cursor-pointer transition-all ${
                  isDragActive
                    ? "border-blue-500 bg-blue-50 dark:bg-blue-900/20"
                    : "border-slate-300 dark:border-slate-700 hover:border-blue-400"
                }`}
              >
                <input {...getInputProps()} />
                {parsing ? (
                  <Loader2
                    size={48}
                    className="mx-auto text-blue-500 animate-spin"
                  />
                ) : (
                  <FileText size={48} className="mx-auto text-slate-400 mb-4" />
                )}
                <p className="text-slate-600 dark:text-slate-400">
                  {parsing
                    ? t("transactions.wizard.parsing")
                    : t("transactions.wizard.drop_file")}
                </p>
                <p className="text-sm text-slate-400 mt-2">
                  {t("transactions.wizard.or_click")}
                </p>
              </div>

              {parseErrors.length > 0 && (
                <div className="bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-xl p-4">
                  <div className="flex items-center gap-2 text-rose-600 font-medium mb-2">
                    <AlertCircle size={16} />
                    Errori
                  </div>
                  {parseErrors.map((err, idx) => (
                    <p key={idx} className="text-sm text-rose-600">
                      {err}
                    </p>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* Step 3: Preview */}
          {step === "preview" && (
            <div className="space-y-4">
              {duplicatesSkipped > 0 && (
                <div className="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4 flex items-center gap-3">
                  <AlertCircle size={20} className="text-amber-500" />
                  <p className="text-sm text-amber-700 dark:text-amber-400">
                    <strong>
                      {duplicatesSkipped} transazioni duplicate ignorate.
                    </strong>{" "}
                    (Già presenti nel sistema)
                  </p>
                </div>
              )}

              <div className="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-xl p-4 flex items-center gap-3">
                <CheckCircle2 size={24} className="text-emerald-500" />
                <div>
                  <p className="font-bold text-emerald-700 dark:text-emerald-400">
                    {parsedTransactions.length} nuove transazioni trovate
                  </p>
                  <p className="text-sm text-emerald-600 dark:text-emerald-500">
                    Da {file?.name}
                  </p>
                </div>
              </div>

              {transferMatches.length > 0 && (
                <div className="bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800 rounded-xl p-4 flex items-center gap-3">
                  <ArrowLeftRight size={20} className="text-sky-500" />
                  <p className="text-sm text-sky-700 dark:text-sky-400">
                    <strong>
                      {transferMatches.length} trasferimenti interni
                      rilevati.
                    </strong>{" "}
                    Abbinati a movimenti già presenti su un altro conto:
                    verranno esclusi da entrate/uscite.
                  </p>
                </div>
              )}

              {/* Transaction Preview List */}
              <div className="max-h-[300px] overflow-y-auto space-y-2">
                {parsedTransactions.slice(0, 10).map((tx) => {
                  const isTransfer = transferMatches.some(
                    (m) => m.transactionId === tx.id
                  );
                  return (
                    <div
                      key={tx.id}
                      className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800 rounded-lg"
                    >
                      <div>
                        <div className="flex items-center gap-2">
                          <p className="font-medium text-slate-800 dark:text-white text-sm truncate max-w-[260px]">
                            {tx.description}
                          </p>
                          {isTransfer && (
                            <span
                              title="Trasferimento interno rilevato — escluso da entrate/uscite"
                              className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/40 text-sky-600 dark:text-sky-400 text-[10px] font-bold uppercase shrink-0"
                            >
                              <ArrowLeftRight size={10} />
                              Giroconto
                            </span>
                          )}
                        </div>
                        <p className="text-xs text-slate-500">{tx.date}</p>
                      </div>
                      <span
                        className={`font-mono font-bold ${
                          isTransfer
                            ? "text-sky-500"
                            : tx.type === "INCOME"
                            ? "text-emerald-500"
                            : "text-rose-500"
                        }`}
                      >
                        {isTransfer ? "" : tx.type === "INCOME" ? "+" : "-"}€
                        {tx.amount.toFixed(2)}
                      </span>
                    </div>
                  );
                })}
                {parsedTransactions.length > 10 && (
                  <p className="text-center text-slate-500 text-sm py-2">
                    ...e altre {parsedTransactions.length - 10} transazioni
                  </p>
                )}
              </div>
            </div>
          )}

          {/* Step 4: Complete */}
          {step === "complete" && (
            <div className="text-center py-8">
              <CheckCircle2
                size={64}
                className="mx-auto text-emerald-500 mb-4"
              />
              <h3 className="text-xl font-bold text-slate-800 dark:text-white mb-2">
                Importazione Completata!
              </h3>
              <p className="text-slate-500">
                {importedCount} transazioni importate con successo
              </p>
            </div>
          )}
        </div>

        {/* Footer */}
        <div className="p-4 border-t border-slate-200 dark:border-slate-800 flex justify-between">
          <Button variant="ghost" onClick={handleClose}>
            {step === "complete" ? "Chiudi" : "Annulla"}
          </Button>

          {step === "bank" && (
            <Button
              variant="primary"
              onClick={() => setStep("upload")}
              disabled={!selectedBankId}
              icon={<ChevronRight size={16} />}
            >
              Continua
            </Button>
          )}

          {step === "preview" && (
            <Button
              variant="primary"
              onClick={handleImport}
              className="bg-emerald-500 hover:bg-emerald-600"
            >
              Importa {parsedTransactions.length} transazioni
            </Button>
          )}
        </div>
      </div>
    </div>
  );
};

export default ImportWizard;
