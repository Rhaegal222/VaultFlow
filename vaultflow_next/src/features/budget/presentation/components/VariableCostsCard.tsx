"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  ShoppingBasket,
  Plus,
  Trash2,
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
import { ConfigurationCard } from "@/core/ui/ConfigurationCard";
import { Button } from "@/core/ui";
import { formatCurrency } from "@/shared/utils";
import i18n from "@/core/i18n";
import { useBudget } from "../../application/useBudget";
import ExpenseModal from "./ExpenseModal";
import { usePrivacy } from "@context/PrivacyContext";

// Category localization keys
const CATEGORY_KEYS: Record<string, string> = {
  food: "budget.cat_food",
  groceries: "budget.cat_groceries",
  transport: "budget.cat_transport",
  fuel: "budget.cat_fuel",
  health: "budget.cat_health",
  entertainment: "budget.cat_entertainment",
  shopping: "budget.cat_shopping",
  utilities: "budget.cat_utilities",
  other: "budget.cat_other",
};

// Helper to get category icon
const getCategoryIcon = (id: string) => {
  switch (id) {
    case "food":
      return <Utensils size={16} />;
    case "groceries":
      return <ShoppingCart size={16} />;
    case "transport":
      return <Car size={16} />;
    case "fuel":
      return <Fuel size={16} />;
    case "health":
      return <Heart size={16} />;
    case "entertainment":
      return <Film size={16} />;
    case "shopping":
      return <ShoppingBag size={16} />;
    case "utilities":
      return <Lightbulb size={16} />;
    case "other":
    default:
      return <Package size={16} />;
  }
};

const VariableCostsCard = () => {
  const { t } = useTranslation();
  const { getCurrentMonthExpenses, getSpentThisMonth, deleteExpense } =
    useBudget();
  const { isPrivacyMode } = usePrivacy();

  const [showExpenseModal, setShowExpenseModal] = useState(false);

  const expenses = getCurrentMonthExpenses();
  const totalSpent = getSpentThisMonth();

  const handleOpenAddExpense = (e: React.MouseEvent) => {
    e.stopPropagation();
    setShowExpenseModal(true);
  };

  return (
    <>
      <ConfigurationCard
        className="transition-colors"
        icon={<ShoppingBasket className="text-amber-500" size={24} />}
        title={t("budget.variable_costs")}
        subtitle={t(
          "budget.variable_subtitle",
          "Spese variabili del mese corrente"
        )}
        topRightValue={formatCurrency(
          totalSpent,
          i18n.language,
          "EUR",
          isPrivacyMode
        )}
        topRightLabel={t("budget.spent_this_month", "Speso questo mese")}
        topRightValueClassName="text-amber-600 dark:text-amber-400"
      >
        {/* Expenses Section */}
        <div className="flex justify-between items-center mb-6">
          <span className="text-xs font-bold text-slate-500 uppercase tracking-wider">
            {t("budget.expenses_this_month", "Spese del mese")}
          </span>
          <Button
            onClick={handleOpenAddExpense}
            icon={<Plus size={18} />}
            color="blue"
            size="md"
          >
            {t("budget.add_expense", "Aggiungi Spesa")}
          </Button>
        </div>

        {/* Expenses List */}
        <div className="space-y-3 mb-6">
          {expenses.length === 0 ? (
            <p className="text-center py-4 text-sm text-slate-400 italic">
              {t("budget.no_expenses", "Nessuna spesa registrata questo mese")}
            </p>
          ) : (
            expenses.map((exp) => (
              <div
                key={exp.id}
                className="flex items-center justify-between p-3 bg-amber-50 dark:bg-amber-900/10 rounded-lg border border-amber-200 dark:border-amber-800"
              >
                <div className="flex items-center gap-3">
                  <div className="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center text-amber-600 dark:text-amber-400">
                    {getCategoryIcon(exp.categoryId || "other")}
                  </div>
                  <div>
                    <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                      {exp.description}
                    </p>
                    <p className="text-[10px] text-slate-500">
                      {new Date(exp.date).toLocaleDateString(i18n.language)} •{" "}
                      {t(
                        CATEGORY_KEYS[exp.categoryId || "other"] ||
                          "budget.cat_other"
                      )}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-2">
                  <p className="font-mono font-bold text-amber-600 dark:text-amber-400">
                    -
                    {formatCurrency(
                      exp.amount,
                      i18n.language,
                      "EUR",
                      isPrivacyMode
                    )}
                  </p>
                  <button
                    onClick={(e) => {
                      e.stopPropagation();
                      deleteExpense(exp.id);
                    }}
                    className="p-1 text-slate-400 hover:text-red-500 transition-colors"
                  >
                    <Trash2 size={14} />
                  </button>
                </div>
              </div>
            ))
          )}
        </div>
      </ConfigurationCard>

      <ExpenseModal
        isOpen={showExpenseModal}
        onClose={() => setShowExpenseModal(false)}
      />
    </>
  );
};

export default VariableCostsCard;
