import React, { useState } from "react";
import {
  X,
  Receipt,
  Utensils,
  ShoppingCart,
  Car,
  Fuel,
  Heart,
  Film,
  ShoppingBag,
  Lightbulb,
  Package,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import ModalFooter from "../../../../core/ui/ModalFooter";
import { Button } from "../../../../core/ui";
import { formatCurrency } from "../../../../shared/utils";
import { useBudget } from "../../application/useBudget";
import i18n from "../../../../core/i18n";

// Predefined expense categories
const EXPENSE_CATEGORIES = [
  { id: "food", labelKey: "budget.cat_food" },
  { id: "groceries", labelKey: "budget.cat_groceries" },
  { id: "transport", labelKey: "budget.cat_transport" },
  { id: "fuel", labelKey: "budget.cat_fuel" },
  { id: "health", labelKey: "budget.cat_health" },
  { id: "entertainment", labelKey: "budget.cat_entertainment" },
  { id: "shopping", labelKey: "budget.cat_shopping" },
  { id: "utilities", labelKey: "budget.cat_utilities" },
  { id: "other", labelKey: "budget.cat_other" },
];

// Helper to get category icon
const getCategoryIcon = (id: string) => {
  switch (id) {
    case "food":
      return <Utensils size={18} />;
    case "groceries":
      return <ShoppingCart size={18} />;
    case "transport":
      return <Car size={18} />;
    case "fuel":
      return <Fuel size={18} />;
    case "health":
      return <Heart size={18} />;
    case "entertainment":
      return <Film size={18} />;
    case "shopping":
      return <ShoppingBag size={18} />;
    case "utilities":
      return <Lightbulb size={18} />;
    case "other":
    default:
      return <Package size={18} />;
  }
};

interface ExpenseModalProps {
  isOpen: boolean;
  onClose: () => void;
}

const ExpenseModal: React.FC<ExpenseModalProps> = ({ isOpen, onClose }) => {
  const { t } = useTranslation();
  const { addExpense } = useBudget();

  const [name, setName] = useState("");
  const [amount, setAmount] = useState("");
  const [categoryId, setCategoryId] = useState<string>("other");
  const [date, setDate] = useState(new Date().toISOString().split("T")[0]);

  if (!isOpen) return null;

  const parsedAmount = parseFloat(amount) || 0;

  const handleSave = () => {
    if (parsedAmount <= 0 || !name.trim()) return;

    // Use category name as description prefix
    const selectedCat = EXPENSE_CATEGORIES.find((c) => c.id === categoryId);
    const description = name.trim();

    addExpense(parsedAmount, description, categoryId);
    setName("");
    setAmount("");
    setCategoryId("other");
    setDate(new Date().toISOString().split("T")[0]);
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-300">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-amber-500/10 rounded-lg">
              <Receipt className="text-amber-500" size={20} />
            </div>
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {t("budget.add_expense", "Aggiungi Spesa")}
              </h2>
              <p className="text-xs text-slate-500">
                {t(
                  "budget.expense_subtitle",
                  "Registra una spesa dal budget mensile"
                )}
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
          {/* Name */}
          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("budget.expense_name", "Nome")}
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t(
                "budget.expense_name_placeholder",
                "es. Cena al ristorante"
              )}
              className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white focus:border-amber-500 outline-none font-medium transition-colors"
            />
          </div>

          {/* Category */}
          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("budget.expense_category", "Categoria")}
            </label>
            <div className="grid grid-cols-3 gap-2">
              {EXPENSE_CATEGORIES.map((cat) => (
                <Button
                  key={cat.id}
                  onClick={() => setCategoryId(cat.id)}
                  variant="ghost"
                  className={`p-2 rounded-lg border flex flex-col items-center gap-1 text-[10px] font-bold transition-all h-auto ${
                    categoryId === cat.id
                      ? "bg-amber-100 dark:bg-amber-900/30 border-amber-500 text-amber-700 dark:text-amber-300 hover:bg-amber-200 hover:text-amber-700"
                      : "bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                  }`}
                >
                  {getCategoryIcon(cat.id)}
                  {t(cat.labelKey, cat.id)}
                </Button>
              ))}
            </div>
          </div>

          {/* Amount & Date Row */}
          <div className="grid grid-cols-2 gap-4">
            {/* Amount */}
            <div>
              <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                {t("budget.expense_amount", "Importo")}
              </label>
              <div className="relative">
                <input
                  type="number"
                  value={amount}
                  onChange={(e) => setAmount(e.target.value)}
                  placeholder="0.00"
                  className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white focus:border-amber-500 outline-none font-mono text-lg font-bold transition-colors"
                />
                <span className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold">
                  €
                </span>
              </div>
            </div>

            {/* Date */}
            <div>
              <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
                {t("budget.expense_date", "Data")}
              </label>
              <div className="relative">
                <input
                  type="date"
                  value={date}
                  onChange={(e) => setDate(e.target.value)}
                  className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white focus:border-amber-500 outline-none font-medium transition-colors"
                />
              </div>
            </div>
          </div>
        </div>

        {/* Footer */}
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          isSaveDisabled={parsedAmount <= 0 || !name.trim()}
          themeColor="blue"
          summary={{
            leftLabel: t("budget.expense_amount", "Importo"),
            leftValue: formatCurrency(parsedAmount, i18n.language),
            rightLabel: t("budget.from_budget", "Dal budget"),
            rightValue: formatCurrency(parsedAmount, i18n.language),
          }}
        />
      </div>
    </div>
  );
};

export default ExpenseModal;
