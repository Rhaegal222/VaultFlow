import React, { useState, useEffect } from "react";
import { X, CheckCircle2 } from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund, FundSubItem, Frequency } from "../../types";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../services/financeService";
import { FUND_TEMPLATES } from "../../constants";
import ModalFooter from "../ui/ModalFooter";
import { Button } from "../ui";

interface FundTemplateModalProps {
  isOpen: boolean;
  templateId: string | null;
  onClose: () => void;
  onSave: (fund: SinkingFund) => void;
}

const FREQUENCY_OPTIONS: {
  value: Frequency;
  label: string;
  labelEn: string;
}[] = [
  { value: "MONTHLY", label: "Mensile", labelEn: "Monthly" },
  { value: "QUARTERLY", label: "Trimestrale", labelEn: "Quarterly" },
  { value: "BIANNUAL", label: "Semestrale", labelEn: "Semi-annual" },
  { value: "ANNUAL", label: "Annuale", labelEn: "Annual" },
  { value: "BIENNIAL", label: "Biennale", labelEn: "Biennial" },
];

const FundTemplateModal: React.FC<FundTemplateModalProps> = ({
  isOpen,
  templateId,
  onClose,
  onSave,
}) => {
  const { t, i18n } = useTranslation();
  const [fundName, setFundName] = useState("");
  const [items, setItems] = useState<
    Array<{
      id: string;
      label: string;
      amount: number;
      frequency: Frequency;
      isEssential: boolean;
    }>
  >([]);

  useEffect(() => {
    if (isOpen && templateId) {
      const template =
        FUND_TEMPLATES[templateId as keyof typeof FUND_TEMPLATES];
      if (template) {
        setFundName(template.name);
        setItems(
          template.items.map((item) => ({
            id: crypto.randomUUID(),
            label: item.label,
            amount: 0,
            frequency: item.frequency,
            isEssential: true,
          }))
        );
      }
    }
  }, [isOpen, templateId]);

  if (!isOpen || !templateId) return null;

  const template = FUND_TEMPLATES[templateId as keyof typeof FUND_TEMPLATES];
  if (!template) return null;

  const handleSave = () => {
    const fundItems: FundSubItem[] = items.map((item) => ({
      id: item.id,
      label: item.label,
      nominalAmount: item.amount,
      frequency: item.frequency,
      monthlyAllocation: normalizeToMonthly(item.amount, item.frequency),
      isEssential: item.isEssential,
    }));

    const totalMonthly = fundItems.reduce(
      (acc, i) => acc + i.monthlyAllocation,
      0
    );
    const totalAnnual = totalMonthly * 12;

    const newFund: SinkingFund = {
      id: crypto.randomUUID(),
      name: fundName,
      items: fundItems,
      targetAmount: totalAnnual,
      currentBalance: 0,
    };

    onSave(newFund);
    onClose();
  };

  const updateItem = (
    id: string,
    field: "amount" | "frequency" | "label",
    value: any
  ) => {
    setItems(
      items.map((item) => (item.id === id ? { ...item, [field]: value } : item))
    );
  };

  const totalMonthly = items.reduce(
    (acc, item) => acc + normalizeToMonthly(item.amount, item.frequency),
    0
  );
  const totalAnnual = totalMonthly * 12;

  return (
    <div className="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <span className="text-2xl">{template.icon}</span>
            <div>
              <input
                type="text"
                value={fundName}
                onChange={(e) => setFundName(e.target.value)}
                className="bg-transparent font-bold text-lg text-slate-900 dark:text-white outline-none border-b border-transparent hover:border-slate-300 focus:border-emerald-500 transition-colors"
              />
              <p className="text-xs text-slate-500">
                {t("fundModal.configure_template")}
              </p>
            </div>
          </div>
          <Button
            onClick={onClose}
            variant="ghost"
            icon={<X size={24} />}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors w-auto h-auto p-0"
          />
        </div>

        {/* Body */}
        <div className="p-5 overflow-y-auto custom-scrollbar flex-1 space-y-4">
          <InfoBox>{t("fundModal.info_text")}</InfoBox>

          {items.map((item, index) => (
            <div
              key={item.id}
              className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800"
            >
              <div className="flex items-center justify-between mb-3">
                <input
                  type="text"
                  value={item.label}
                  onChange={(e) => updateItem(item.id, "label", e.target.value)}
                  className="bg-transparent font-bold text-slate-800 dark:text-white outline-none border-b border-transparent hover:border-slate-300 focus:border-emerald-500 transition-colors"
                />
                <span className="text-[10px] uppercase font-bold text-slate-400">
                  #{index + 1}
                </span>
              </div>

              <div className="grid grid-cols-2 gap-3">
                {/* Amount */}
                <div>
                  <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                    {t("fundModal.amount")}
                  </label>
                  <div className="relative">
                    <span className="absolute left-3 top-2 text-slate-400 text-sm">
                      €
                    </span>
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      value={item.amount || ""}
                      onChange={(e) =>
                        updateItem(item.id, "amount", Number(e.target.value))
                      }
                      placeholder="0,00"
                      className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-3 py-2 text-sm font-mono text-right focus:border-emerald-500 outline-none"
                    />
                  </div>
                </div>

                {/* Frequency */}
                <div>
                  <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                    {t("fundModal.frequency")}
                  </label>
                  <select
                    value={item.frequency}
                    onChange={(e) =>
                      updateItem(
                        item.id,
                        "frequency",
                        e.target.value as Frequency
                      )
                    }
                    className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-emerald-500 outline-none"
                  >
                    {FREQUENCY_OPTIONS.map((opt) => (
                      <option key={opt.value} value={opt.value}>
                        {i18n.language === "en" ? opt.labelEn : opt.label}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              {/* Monthly equivalent */}
              {item.amount > 0 && (
                <div className="mt-2 text-right">
                  <span className="text-xs text-slate-500">
                    ={" "}
                    <span className="font-mono font-bold text-emerald-500">
                      {formatCurrency(
                        normalizeToMonthly(item.amount, item.frequency),
                        i18n.language
                      )}
                    </span>
                    /mese
                  </span>
                </div>
              )}
            </div>
          ))}
        </div>

        {/* Footer */}
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          isSaveDisabled={items.every((i) => i.amount === 0)}
          themeColor="emerald"
          saveLabel={t("fundModal.add_fund")}
          summary={{
            leftLabel: t("fundModal.annual_total"),
            leftValue: formatCurrency(totalAnnual, i18n.language),
            rightLabel: t("fundModal.monthly_allocation"),
            rightValue: formatCurrency(totalMonthly, i18n.language),
          }}
        />
      </div>
    </div>
  );
};

const InfoBox = ({ children }: { children: React.ReactNode }) => (
  <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3 rounded-lg flex gap-3 text-sm text-blue-800 dark:text-blue-300">
    <div className="mt-0.5">
      <CheckCircle2 size={16} />
    </div>
    <p className="leading-snug">{children}</p>
  </div>
);

export default FundTemplateModal;
