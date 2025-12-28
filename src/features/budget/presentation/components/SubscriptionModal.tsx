import React, { useState, useEffect } from "react";
import { X, CalendarClock } from "lucide-react";
import { useTranslation } from "react-i18next";
import { SubscriptionItem } from "../../domain/types";
import { Frequency } from "../../../../shared/types";
import { Button, InputCurrency, SelectFrequency } from "../../../../core/ui";
import ModalFooter from "../../../../core/ui/ModalFooter";
import { normalizeToMonthly, formatCurrency } from "../../../../shared/utils";
import { getBrandIconWithFallback } from "../utils/brandIcons";

interface SubscriptionModalProps {
  isOpen: boolean;
  subscription: SubscriptionItem | null;
  onClose: () => void;
  onSave: (subscription: SubscriptionItem) => void;
  onDelete?: (id: string) => void;
}

const SubscriptionModal: React.FC<SubscriptionModalProps> = ({
  isOpen,
  subscription,
  onClose,
  onSave,
  onDelete,
}) => {
  const { t, i18n } = useTranslation();
  const isEditing = !!subscription;

  const [name, setName] = useState("");
  const [amount, setAmount] = useState<number>(0);
  const [frequency, setFrequency] = useState<Frequency>("MONTHLY");

  useEffect(() => {
    if (isOpen) {
      if (subscription) {
        setName(subscription.name);
        setAmount(subscription.cost);
        setFrequency(subscription.frequency);
      } else {
        setName("");
        setAmount(0);
        setFrequency("MONTHLY");
      }
    }
  }, [isOpen, subscription]);

  if (!isOpen) return null;

  const monthlyImpact = normalizeToMonthly(amount, frequency);
  const annualImpact = monthlyImpact * 12;

  const handleSave = () => {
    if (!name.trim() || amount <= 0) return;

    onSave({
      id: subscription?.id || crypto.randomUUID(),
      name: name.trim(),
      cost: amount,
      frequency,
      isShared: subscription?.isShared || false,
    });
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-300">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-purple-500/10 rounded-lg">
              <CalendarClock className="text-purple-500" size={20} />
            </div>
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {isEditing ? t("common.edit") : t("common.add")}{" "}
                {t("budget.fixed_costs")}
              </h2>
              <p className="text-xs text-slate-500">
                {t("budget.modal_subtitle", "Abbonamento o utenza ricorrente")}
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
        <div className="p-6 space-y-5">
          {/* Auto-detected Icon Preview */}
          <div className="flex justify-center">
            <div className="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center border border-slate-200 dark:border-slate-700">
              {name.trim() ? (
                <span className="scale-[2]">
                  {getBrandIconWithFallback(name)}
                </span>
              ) : (
                <CalendarClock size={28} className="text-slate-400" />
              )}
            </div>
          </div>

          {/* Service Name */}
          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("budget.service_name_label", "Nome Servizio")}
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t("defaults.new_service", "Nuovo Servizio")}
              className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white focus:border-purple-500 outline-none font-medium transition-colors"
            />
          </div>

          {/* Amount & Frequency Row */}
          <div className="grid grid-cols-2 gap-4">
            {/* Amount - using core/ui InputCurrency */}
            <div>
              <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                {t("budget.cost_label", "Costo")}
              </label>
              <InputCurrency
                value={amount}
                onChange={setAmount}
                size="md"
                focusColor="purple"
              />
            </div>

            {/* Frequency - using core/ui SelectFrequency */}
            <div>
              <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                {t("budget.frequency_label", "Frequenza")}
              </label>
              <SelectFrequency
                value={frequency}
                onChange={setFrequency}
                size="md"
                focusColor="purple"
              />
            </div>
          </div>
        </div>

        {/* Footer */}
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          onDelete={onDelete ? () => onDelete(subscription?.id!) : undefined}
          isEditing={isEditing}
          isSaveDisabled={!name.trim() || amount <= 0}
          themeColor="purple"
          summary={{
            leftLabel: t("budget.monthly_total", "Costo Mensile"),
            leftValue: formatCurrency(monthlyImpact, i18n.language),
            rightLabel: t("budget.annual_total", "Costo Annuale"),
            rightValue: formatCurrency(annualImpact, i18n.language),
          }}
        />
      </div>
    </div>
  );
};

export default SubscriptionModal;
