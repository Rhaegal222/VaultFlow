import React, { useState, useEffect } from "react";
import { X, ShoppingBag } from "lucide-react";
import { useTranslation } from "react-i18next";
import { BudgetCategory } from "../../domain/types";
import { Frequency } from "../../../../shared/types";
import { RecurrenceInput } from "@/components/modals/configuration/RecurrenceInput";
import ModalFooter from "../../../../core/ui/ModalFooter";
import { Button } from "../../../../core/ui";
import { normalizeToMonthly, formatCurrency } from "../../../../shared/utils";
import { Info } from "lucide-react";

interface CategoryModalProps {
  isOpen: boolean;
  category: BudgetCategory | null;
  onClose: () => void;
  onSave: (category: BudgetCategory) => void;
  onDelete?: (id: string) => void;
}

const CategoryModal: React.FC<CategoryModalProps> = ({
  isOpen,
  category,
  onClose,
  onSave,
  onDelete,
}) => {
  const { t, i18n } = useTranslation();
  const isEditing = !!category;

  const [name, setName] = useState("");
  const [amount, setAmount] = useState(0);
  const [frequency, setFrequency] = useState<Frequency>("WEEKLY");

  useEffect(() => {
    if (isOpen) {
      if (category) {
        setName(category.name);
        setAmount(category.amount);
        setFrequency(category.frequency);
      } else {
        setName("");
        setAmount(0);
        setFrequency("WEEKLY");
      }
    }
  }, [isOpen, category]);

  if (!isOpen) return null;

  const monthlyImpact = normalizeToMonthly(amount, frequency);

  const handleSave = () => {
    if (!name.trim()) return;

    onSave({
      id: category?.id || crypto.randomUUID(),
      name: name.trim(),
      amount,
      frequency,
      icon: category?.icon || "shopping-bag",
    });
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-300">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-500/10 rounded-lg">
              <ShoppingBag className="text-blue-500" size={20} />
            </div>
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {isEditing ? t("common.edit") : t("common.add")}{" "}
                {t("budget.variable_costs")}
              </h2>
              <p className="text-xs text-slate-500">
                {t("budget.modal_subtitle")}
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
        <div className="p-6 space-y-6">
          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("config.assets.name_label")}
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t("budget.new_category_name")}
              className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white focus:border-blue-500 outline-none font-medium transition-colors"
            />
          </div>

          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("budget.total_monthly")}
            </label>
            <RecurrenceInput
              amount={amount}
              frequency={frequency}
              onChange={(updates) => {
                if (updates.amount !== undefined) setAmount(updates.amount);
                if (updates.frequency !== undefined)
                  setFrequency(updates.frequency);
              }}
            />
          </div>

          {/* Info about implicit rollover */}
          <div className="flex items-start gap-3 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
            <Info size={18} className="text-blue-500 shrink-0 mt-0.5" />
            <p className="text-xs text-blue-700 dark:text-blue-300">
              {t(
                "budget.rollover_info",
                "Il budget non utilizzato resta automaticamente nel conto accantonamento per il mese successivo."
              )}
            </p>
          </div>
        </div>

        {/* Footer */}
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          onDelete={onDelete ? () => onDelete(category?.id!) : undefined}
          isEditing={isEditing}
          isSaveDisabled={!name.trim()}
          themeColor="blue"
          summary={{
            leftLabel: t("frequency.monthly"),
            leftValue: formatCurrency(monthlyImpact, i18n.language),
            rightLabel: t("budget.total_monthly"),
            rightValue: formatCurrency(monthlyImpact, i18n.language),
          }}
        />
      </div>
    </div>
  );
};

export default CategoryModal;
