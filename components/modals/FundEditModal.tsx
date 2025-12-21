import React, { useState, useEffect } from "react";
import { Trash2, PiggyBank, Plus, X } from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund, FundSubItem, Frequency } from "../../types";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../services/financeService";
import { CURRENCIES } from "../ui/CurrencySelector";
import { useFinance } from "../../context/FinanceContext";

interface FundEditModalProps {
  isOpen: boolean;
  fund: SinkingFund | null;
  onClose: () => void;
  onSave: (fund: SinkingFund) => void;
  onDelete?: (fundId: string) => void;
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

const FundEditModal: React.FC<FundEditModalProps> = ({
  isOpen,
  fund,
  onClose,
  onSave,
  onDelete,
}) => {
  const { t, i18n } = useTranslation();
  const { configuration } = useFinance();
  const currencySymbol =
    CURRENCIES.find((c) => c.code === configuration.currency)?.symbol || "€";
  const isEditing = !!fund;

  const [name, setName] = useState("");
  const [targetAmount, setTargetAmount] = useState<number>(0);
  const [items, setItems] = useState<FundSubItem[]>([]);
  const [deadline, setDeadline] = useState<string>("");

  useEffect(() => {
    if (isOpen) {
      if (fund) {
        setName(fund.name);
        setTargetAmount(fund.targetAmount || 0);
        setItems(fund.items.map((item) => ({ ...item })));
        setDeadline(fund.deadline || "");
      } else {
        setName("");
        setTargetAmount(0);
        setItems([]);
        setDeadline("");
      }
    }
  }, [isOpen, fund]);

  // Auto-calculate monthly allocation based on deadline
  const calculateWithDeadline = (target: number, dateStr: string) => {
    if (!target || !dateStr) return 0;
    const today = new Date();
    const targetDate = new Date(dateStr);

    // Month difference
    const months =
      (targetDate.getFullYear() - today.getFullYear()) * 12 +
      (targetDate.getMonth() - today.getMonth());

    // Minimal 1 month to avoid divide by zero or negative
    const monthsLeft = Math.max(1, months);

    return Math.ceil(target / monthsLeft);
  };

  useEffect(() => {
    if (deadline && targetAmount > 0) {
      // Logic: If deadline is set, we assume the user wants the system to help calculate.
      // We will update the FIRST item (usually "Risparmio" or "Allocation") to match the required flow.
      const monthlyNeeded = calculateWithDeadline(targetAmount, deadline);

      if (items.length > 0) {
        // Update first item
        const firstItem = items[0];
        // Only update if it differs significantly to avoid loops, though useEffect deps handle this.
        // We set allocation directly.
        // For simple funds ("Obiettivo con scadenza"), normally there is 1 item.
        const newItems = items.map((item, idx) => {
          if (idx === 0) {
            // If frequency is MONTHLY, nominal = monthly allocation
            // If ANNUAL, nominal = allocation * 12 ??
            // Let's assume MONTHLY frequency for deadline-based goals usually.
            // We'll just update nominalAmount assuming it is MONTHLY.
            // If user changed frequency to ANNUAL, we multiply by 12.
            let multiplier = 1;
            if (item.frequency === "ANNUAL") multiplier = 12;
            if (item.frequency === "WEEKLY") multiplier = 0.25; // Approx

            return {
              ...item,
              nominalAmount: Number((monthlyNeeded * multiplier).toFixed(2)),
              monthlyAllocation: monthlyNeeded,
            };
          }
          return item;
        });
        setItems(newItems);
      } else {
        // If no items, add one
        setItems([
          {
            id: crypto.randomUUID(),
            label: t("defaults.new_item"),
            nominalAmount: monthlyNeeded,
            monthlyAllocation: monthlyNeeded,
            frequency: "MONTHLY",
            isEssential: true,
          },
        ]);
      }
    }
  }, [deadline, targetAmount]); // Removed items to avoid loop (we update items inside) - actually careful here.
  // If we update items, calculating monthlyNeeded triggers? No.
  // But updating items triggers nothing here.
  // Wait, if I change deadline, I update items.
  // If I change targetAmount, I update items.
  // Perfect.

  if (!isOpen) return null;

  const addItem = () => {
    setItems([
      ...items,
      {
        id: crypto.randomUUID(),
        label: t("defaults.new_item"),
        nominalAmount: 0,
        monthlyAllocation: 0,
        frequency: "MONTHLY",
        isEssential: true,
      },
    ]);
  };

  const removeItem = (itemId: string) => {
    setItems(items.filter((i) => i.id !== itemId));
  };

  const updateItem = (itemId: string, field: keyof FundSubItem, value: any) => {
    setItems(
      items.map((item) => {
        if (item.id === itemId) {
          const updated = { ...item, [field]: value };
          // Recalculate monthlyAllocation when amount or frequency changes
          if (field === "nominalAmount" || field === "frequency") {
            const amount =
              field === "nominalAmount" ? value : item.nominalAmount;
            const freq = field === "frequency" ? value : item.frequency;
            // Use standard calculation, or override if deadline exists?
            // If user manually changes item, we respect it, possibly breaking the deadline math.
            // That's fine, user control is priority.
            updated.monthlyAllocation =
              Math.round(normalizeToMonthly(amount, freq) * 100) / 100;
          }
          return updated;
        }
        return item;
      })
    );
  };

  const totalMonthly = items.reduce(
    (sum, item) => sum + (item.monthlyAllocation || 0),
    0
  );
  const totalAnnual = totalMonthly * 12;

  const handleSave = () => {
    if (!name.trim()) return;

    const savedFund: SinkingFund = {
      id: fund?.id || crypto.randomUUID(),
      name: name.trim(),
      targetAmount,
      currentBalance: fund?.currentBalance || 0,
      items,
      deadline: deadline || undefined, // Save deadline
      linkedVehicleId: fund?.linkedVehicleId,
    };

    onSave(savedFund);
    onClose();
  };

  const handleDelete = () => {
    if (fund && onDelete && confirm(t("fundEditModal.confirm_delete"))) {
      onDelete(fund.id);
      onClose();
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-500/10 rounded-lg">
              <PiggyBank className="text-blue-500" size={20} />
            </div>
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {isEditing
                  ? t("fundEditModal.edit_title")
                  : t("fundEditModal.add_title")}
              </h2>
              <p className="text-xs text-slate-500">
                {t("fundEditModal.subtitle")}
              </p>
            </div>
          </div>
          <button
            onClick={onClose}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors text-2xl"
          >
            &times;
          </button>
        </div>

        {/* Body */}
        <div className="p-5 overflow-y-auto custom-scrollbar flex-1 space-y-4">
          {/* Fund Name */}
          <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("fundEditModal.name")}
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t("fundEditModal.name_placeholder")}
              className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-4 py-3 text-slate-900 dark:text-white focus:border-blue-500 outline-none font-medium"
            />
          </div>

          {/* Target Amount */}
          {/* Target Amount & Deadline Row */}
          <div className="grid grid-cols-2 gap-4">
            <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
              <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                {t("fundEditModal.target")}
              </label>
              <div className="relative">
                <span className="absolute left-3 top-2.5 text-slate-400">
                  {currencySymbol}
                </span>
                <input
                  type="number"
                  min="0"
                  value={targetAmount || ""}
                  onChange={(e) => setTargetAmount(Number(e.target.value))}
                  placeholder="0"
                  className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-4 py-2 font-mono text-right focus:border-blue-500 outline-none"
                />
              </div>
            </div>

            <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
              <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                Scadenza (Opzionale)
              </label>
              <input
                type="date"
                value={deadline}
                onChange={(e) => setDeadline(e.target.value)}
                className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none"
              />
            </div>
          </div>

          {/* Items Section */}
          <div className="space-y-3">
            <div className="flex justify-between items-center">
              <label className="text-[10px] uppercase font-bold text-slate-400">
                {t("fundEditModal.items")}
              </label>
              <button
                onClick={addItem}
                className="text-xs text-blue-500 hover:text-blue-400 font-bold flex items-center gap-1"
              >
                <Plus size={14} /> {t("fundEditModal.add_item")}
              </button>
            </div>

            {items.length === 0 && (
              <p className="text-center text-slate-400 text-sm py-4">
                {t("fundEditModal.no_items")}
              </p>
            )}

            {items.map((item, index) => (
              <div
                key={item.id}
                className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3"
              >
                <div className="flex justify-between items-center">
                  <input
                    type="text"
                    value={item.label}
                    onChange={(e) =>
                      updateItem(item.id, "label", e.target.value)
                    }
                    className="bg-transparent font-bold text-slate-800 dark:text-white outline-none border-b border-transparent focus:border-blue-500 flex-1"
                  />
                  <button
                    onClick={() => removeItem(item.id)}
                    className="text-rose-500 hover:text-rose-400 p-1"
                  >
                    <Trash2 size={14} />
                  </button>
                </div>

                <div className="grid grid-cols-2 gap-3">
                  <div>
                    <label className="text-[10px] uppercase text-slate-400 block mb-1">
                      {t("fundEditModal.amount")}
                    </label>
                    <div className="relative">
                      <span className="absolute left-3 top-2 text-slate-400 text-sm">
                        {currencySymbol}
                      </span>
                      <input
                        type="number"
                        min="0"
                        value={item.nominalAmount || ""}
                        onChange={(e) =>
                          updateItem(
                            item.id,
                            "nominalAmount",
                            Number(e.target.value)
                          )
                        }
                        className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-4 py-2 font-mono text-right text-sm focus:border-blue-500 outline-none"
                      />
                    </div>
                  </div>
                  <div>
                    <label className="text-[10px] uppercase text-slate-400 block mb-1">
                      {t("fundEditModal.frequency")}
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
                      className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 outline-none"
                    >
                      {FREQUENCY_OPTIONS.map((opt) => (
                        <option key={opt.value} value={opt.value}>
                          {i18n.language === "en" ? opt.labelEn : opt.label}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                {item.nominalAmount > 0 && (
                  <p className="text-xs text-slate-400 text-right">
                    ={" "}
                    <span className="font-mono text-blue-500">
                      {formatCurrency(
                        item.monthlyAllocation,
                        i18n.language,
                        configuration.currency
                      )}
                    </span>
                    /mese
                  </p>
                )}
              </div>
            ))}
          </div>
        </div>

        {/* Summary & Footer */}
        <div className="p-5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 shrink-0">
          {/* Summary */}
          <div className="flex justify-between items-center mb-4 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
            <div>
              <p className="text-[10px] uppercase font-bold text-blue-600 dark:text-blue-400">
                {t("fundEditModal.annual_total")}
              </p>
              <p className="font-mono font-bold text-lg text-blue-700 dark:text-blue-300">
                {formatCurrency(
                  totalAnnual,
                  i18n.language,
                  configuration.currency
                )}
              </p>
            </div>
            <div className="text-right">
              <p className="text-[10px] uppercase font-bold text-blue-600 dark:text-blue-400">
                {t("fundEditModal.monthly_total")}
              </p>
              <p className="font-mono font-bold text-lg text-blue-700 dark:text-blue-300">
                {formatCurrency(
                  totalMonthly,
                  i18n.language,
                  configuration.currency
                )}
              </p>
            </div>
          </div>

          {/* Actions */}
          <div className="flex gap-3">
            {isEditing && onDelete && (
              <button
                onClick={handleDelete}
                className="p-3 bg-rose-100 dark:bg-rose-900/30 text-rose-600 rounded-xl hover:bg-rose-200 dark:hover:bg-rose-900/50 transition-colors"
                title={t("common.delete")}
              >
                <Trash2 size={18} />
              </button>
            )}
            <button
              onClick={onClose}
              className="flex-1 py-3 bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl font-bold text-sm hover:bg-slate-300 dark:hover:bg-slate-700 transition-colors"
            >
              {t("common.cancel")}
            </button>
            <button
              onClick={handleSave}
              disabled={!name.trim()}
              className="flex-1 py-3 bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-blue-500/20 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {isEditing ? t("fundEditModal.save") : t("fundEditModal.add")}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default FundEditModal;
