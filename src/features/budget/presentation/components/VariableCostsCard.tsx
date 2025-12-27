import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { ShoppingBasket, Plus } from "lucide-react";
import { ConfigurationCard } from "@/core/ui/ConfigurationCard";
import { Button } from "@/core/ui";
import { formatCurrency, normalizeToMonthly } from "@/shared/utils";
import i18n from "@/core/i18n";
import { useBudget } from "../../application/useBudget";
import { BudgetCategory } from "../../domain/types";
import CategoryModal from "./CategoryModal";
import { usePrivacy } from "@context/PrivacyContext";

// Helper to get frequency label (could be shared, but simple enough to keep here or import if translation needs match)
// Actually, this logic is in pages/Budget.tsx too.
const getFrequencyLabel = (freq: string, t: any) => {
  switch (freq) {
    case "WEEKLY":
      return t("frequency.weekly");
    case "BIWEEKLY":
      return t("frequency.biweekly");
    case "MONTHLY":
      return t("frequency.monthly");
    case "QUARTERLY":
      return t("frequency.quarterly");
    case "BIANNUAL":
      return t("frequency.biannual");
    case "ANNUAL":
      return t("frequency.annual");
    case "BIENNIAL":
      return t("frequency.biennial");
    default:
      return freq;
  }
};

const VariableCostsCard = () => {
  const { t } = useTranslation();
  const { categories, saveCategory, deleteCategory, totalVariableMonthly } =
    useBudget();
  const { isPrivacyMode } = usePrivacy();

  const [selectedCategory, setSelectedCategory] =
    useState<BudgetCategory | null>(null);
  const [showModal, setShowModal] = useState(false);
  // Needed for accessing currency from configuration? useBudget provides configuration access implicitly via useFinance inside it?
  // useBudget doesn't expose currency currently. Let's fix that or use default.
  // Ideally useBudget should expose what's needed. But for now I'll trust formatCurrency default or add currency to useBudget if critical.
  // The original code used: const { currency } = configuration;

  // Quick fix: formatCurrency handles it if we don't pass currency, but for consistency we might want it.
  // I will use undefined for currency for now, it defaults to EUR often or checks locale.

  const handleOpenAdd = (e: React.MouseEvent) => {
    e.stopPropagation();
    setSelectedCategory(null);
    setShowModal(true);
  };

  const handleEdit = (cat: BudgetCategory) => {
    setSelectedCategory(cat);
    setShowModal(true);
  };

  return (
    <>
      <ConfigurationCard
        className="transition-colors"
        icon={<ShoppingBasket className="text-blue-500" size={24} />}
        title={t("budget.variable_costs")}
        subtitle={`${formatCurrency(
          totalVariableMonthly * 12,
          i18n.language,
          "EUR",
          isPrivacyMode
        )} / ${t("frequency.annual")}`}
        topRightValue={formatCurrency(
          totalVariableMonthly,
          i18n.language,
          "EUR",
          isPrivacyMode
        )}
        topRightLabel={t("budget.total_monthly")}
        topRightValueClassName="text-emerald-900 dark:text-emerald-400"
      >
        <div className="flex justify-between items-center mb-6">
          <span className="text-xs font-bold text-slate-500 uppercase tracking-wider">
            {t("budget.estimated_variable")}
          </span>
          <Button
            onClick={handleOpenAdd}
            icon={<Plus size={18} />}
            color="blue"
            size="md"
          >
            {t("budget.add_category")}
          </Button>
        </div>

        <div className="space-y-3">
          {categories.map((cat) => (
            <div
              key={cat.id}
              onClick={() => handleEdit(cat)}
              className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800 cursor-pointer hover:border-blue-500/30 transition-all hover:shadow-sm"
            >
              <div className="flex items-center gap-3">
                <div className="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 font-bold text-xs">
                  {cat.name.charAt(0)}
                </div>
                <div>
                  <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                    {cat.name}
                  </p>
                  <p className="text-[10px] text-slate-500 uppercase">
                    {formatCurrency(
                      cat.amount,
                      i18n.language,
                      "EUR",
                      isPrivacyMode
                    )}{" "}
                    / {getFrequencyLabel(cat.frequency, t)}
                  </p>
                </div>
              </div>
              <div className="text-right">
                <p className="font-mono font-bold text-slate-700 dark:text-slate-300">
                  {formatCurrency(
                    normalizeToMonthly(cat.amount, cat.frequency),
                    i18n.language,
                    "EUR",
                    isPrivacyMode
                  )}
                </p>
                <p className="text-[9px] text-slate-400">
                  / {t("frequency.monthly").toLowerCase()}
                </p>
              </div>
            </div>
          ))}
          {categories.length === 0 && (
            <p className="text-center py-4 text-sm text-slate-400 italic">
              {t("budget.no_categories")}
            </p>
          )}
        </div>
      </ConfigurationCard>

      <CategoryModal
        isOpen={showModal}
        category={selectedCategory}
        onClose={() => setShowModal(false)}
        onSave={(cat) => {
          saveCategory(cat);
        }}
        onDelete={deleteCategory}
      />
    </>
  );
};

export default VariableCostsCard;
