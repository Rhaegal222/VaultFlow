"use client";

import React, { useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import { UploadCloud, FileText, Loader2, CheckCircle2, AlertTriangle } from "lucide-react";
import { Button } from "../../../../core/ui";
import { usePayslips } from "../../application/usePayslips";

/**
 * Payslip upload / paste panel.
 *
 * The backend has no PDF-to-text extraction dependency yet (no
 * smalot/pdfparser or similar in composer.json), so this component lets
 * the user select a PDF just to capture its filename, but the actual
 * extracted text must be pasted below until that backend piece exists.
 * A .txt export of the payslip is read automatically.
 */
const PayslipUpload: React.FC = () => {
  const { t } = useTranslation();
  const { uploadPayslip, uploadStatus, error, resetUploadStatus } = usePayslips();
  const [text, setText] = useState("");
  const [fileName, setFileName] = useState<string | undefined>(undefined);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const handleFileSelect = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setFileName(file.name);

    if (file.type === "text/plain" || file.name.endsWith(".txt")) {
      const content = await file.text();
      setText(content);
    }
    // PDFs: no client- or server-side text extraction available yet.
    // The filename is kept for record-keeping; the user pastes the text below.
  };

  const handleSubmit = async () => {
    if (!text.trim()) return;
    const ok = await uploadPayslip({ text, source_file_name: fileName });
    if (ok) {
      setText("");
      setFileName(undefined);
      if (fileInputRef.current) fileInputRef.current.value = "";
    }
  };

  return (
    <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm space-y-4">
      <div className="flex items-center gap-2">
        <UploadCloud size={20} className="text-blue-500" />
        <h3 className="text-lg font-bold text-slate-800 dark:text-white">
          {t("payslips.upload_title", "Carica Busta Paga")}
        </h3>
      </div>
      <p className="text-sm text-slate-500 dark:text-slate-400">
        {t(
          "payslips.upload_hint",
          "Seleziona il PDF (per tenere traccia del nome file) e incolla qui sotto il testo estratto dalla busta paga. L'estrazione automatica del testo dal PDF non è ancora disponibile lato server."
        )}
      </p>

      <div className="flex items-center gap-3">
        <input
          ref={fileInputRef}
          type="file"
          accept=".pdf,.txt"
          onChange={handleFileSelect}
          className="text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-blue-50 dark:file:bg-blue-500/10 file:text-blue-600 dark:file:text-blue-400 file:font-bold hover:file:bg-blue-100 dark:hover:file:bg-blue-500/20"
        />
        {fileName && (
          <span className="flex items-center gap-1 text-xs text-slate-400">
            <FileText size={14} /> {fileName}
          </span>
        )}
      </div>

      <textarea
        value={text}
        onChange={(e) => {
          setText(e.target.value);
          if (uploadStatus !== "idle") resetUploadStatus();
        }}
        placeholder={t(
          "payslips.paste_placeholder",
          "Incolla qui il testo della busta paga..."
        )}
        rows={8}
        className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500"
      />

      <div className="flex items-center justify-between gap-3">
        <div className="text-sm">
          {uploadStatus === "success" && (
            <span className="flex items-center gap-1 text-emerald-500">
              <CheckCircle2 size={16} /> {t("payslips.upload_success", "Busta paga elaborata!")}
            </span>
          )}
          {uploadStatus === "error" && (
            <span className="flex items-center gap-1 text-rose-500">
              <AlertTriangle size={16} /> {error || t("payslips.upload_error", "Errore durante l'elaborazione")}
            </span>
          )}
        </div>
        <Button
          onClick={handleSubmit}
          disabled={!text.trim() || uploadStatus === "uploading"}
          icon={uploadStatus === "uploading" ? <Loader2 size={16} className="animate-spin" /> : undefined}
        >
          {uploadStatus === "uploading"
            ? t("payslips.processing", "Elaborazione...")
            : t("payslips.process", "Elabora con AI")}
        </Button>
      </div>
    </div>
  );
};

export default PayslipUpload;
