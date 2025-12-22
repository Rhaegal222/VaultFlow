import React from "react";
import { Trash2 } from "lucide-react";
import { useTranslation } from "react-i18next";

interface ModalFooterProps {
  onSave: () => void;
  onCancel: () => void;
  onDelete?: () => void;
  saveLabel?: string;
  cancelLabel?: string;
  isSaveDisabled?: boolean;
  isEditing?: boolean;
  themeColor?: "purple" | "blue" | "emerald" | "rose";
  summary?: {
    leftLabel: string;
    leftValue: string;
    rightLabel: string;
    rightValue: string;
  };
}

const ModalFooter: React.FC<ModalFooterProps> = ({
  onSave,
  onCancel,
  onDelete,
  saveLabel,
  cancelLabel,
  isSaveDisabled = false,
  isEditing = false,
  themeColor = "purple",
  summary,
}) => {
  const { t } = useTranslation();

  const colorMap = {
    purple: {
      bg: "bg-purple-50 dark:bg-purple-900/20",
      border: "border-purple-200 dark:border-purple-800",
      text: "text-purple-600 dark:text-purple-400",
      value: "text-purple-700 dark:text-purple-300",
      btn: "bg-purple-600 hover:bg-purple-500 shadow-purple-500/20",
    },
    blue: {
      bg: "bg-blue-50 dark:bg-blue-900/20",
      border: "border-blue-200 dark:border-blue-800",
      text: "text-blue-600 dark:text-blue-400",
      value: "text-blue-700 dark:text-blue-300",
      btn: "bg-blue-600 hover:bg-blue-500 shadow-blue-500/20",
    },
    emerald: {
      bg: "bg-emerald-50 dark:bg-emerald-900/20",
      border: "border-emerald-200 dark:border-emerald-800",
      text: "text-emerald-600 dark:text-emerald-400",
      value: "text-emerald-700 dark:text-emerald-300",
      btn: "bg-emerald-600 hover:bg-emerald-500 shadow-emerald-500/20",
    },
    rose: {
      bg: "bg-rose-50 dark:bg-rose-900/20",
      border: "border-rose-200 dark:border-rose-800",
      text: "text-rose-600 dark:text-rose-400",
      value: "text-rose-700 dark:text-rose-300",
      btn: "bg-rose-600 hover:bg-rose-500 shadow-rose-500/20",
    },
  };

  const colors = colorMap[themeColor];

  return (
    <div className="p-5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 shrink-0">
      {/* Summary Box */}
      {summary && (
        <div
          className={`flex justify-between items-center mb-4 p-3 rounded-lg border ${colors.bg} ${colors.border}`}
        >
          <div>
            <p className={`text-[10px] uppercase font-bold ${colors.text}`}>
              {summary.leftLabel}
            </p>
            <p className={`font-mono font-bold text-lg ${colors.value}`}>
              {summary.leftValue}
            </p>
          </div>
          <div className="text-right">
            <p className={`text-[10px] uppercase font-bold ${colors.text}`}>
              {summary.rightLabel}
            </p>
            <p className={`font-mono font-bold text-lg ${colors.value}`}>
              {summary.rightValue}
            </p>
          </div>
        </div>
      )}

      {/* Actions */}
      <div className="flex gap-3">
        {isEditing && onDelete && (
          <button
            onClick={(e) => {
              e.stopPropagation();
              onDelete();
            }}
            className="p-3 bg-rose-100 dark:bg-rose-900/30 text-rose-600 rounded-xl hover:bg-rose-200 dark:hover:bg-rose-900/50 transition-colors"
            title={t("common.delete")}
          >
            <Trash2 size={18} />
          </button>
        )}
        <button
          onClick={(e) => {
            e.stopPropagation();
            onCancel();
          }}
          className="flex-1 py-3 bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl font-bold text-sm hover:bg-slate-300 dark:hover:bg-slate-700 transition-colors"
        >
          {cancelLabel || t("common.cancel")}
        </button>
        <button
          onClick={(e) => {
            e.stopPropagation();
            onSave();
          }}
          disabled={isSaveDisabled}
          className={`flex-1 py-3 text-white rounded-xl font-bold text-sm shadow-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${colors.btn}`}
        >
          {saveLabel || (isEditing ? t("common.save") : t("common.add"))}
        </button>
      </div>
    </div>
  );
};

export default ModalFooter;
