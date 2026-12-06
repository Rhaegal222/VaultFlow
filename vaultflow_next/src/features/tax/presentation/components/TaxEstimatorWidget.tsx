"use client";

import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Calculator, Percent } from "lucide-react";
import { useTax } from "../../application/useTax";
import { formatCurrency } from "../../../../shared/utils";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const TaxEstimatorWidget: React.FC = () => {
  const { estimateTax, getAnnualGrossIncome } = useTax();
  const { t, i18n } = useTranslation();
  const { setValidationResult } = useFeatureValidation("tax");

  const annualIncome = getAnnualGrossIncome();
  const { tax, effectiveRate } = estimateTax(annualIncome);

  useEffect(() => {
    setValidationResult({ isValid: true, issues: [] });
  }, [setValidationResult]);

  return (
    <WidgetCard
      title={t("tax.estimator", "Stima IRPEF")}
      subtitle={t("tax.based_on_income", "Su reddito annuo")}
      icon={<Calculator size={20} />}
      iconClassName="bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400"
      glowColor="rose"
      detailsLink="/tax"
      metric={formatCurrency(tax, i18n.language)}
      metricLabel={t("tax.estimated_annual", "STIMA ANNUALE")}
    >
      <div className="flex-1 flex flex-col justify-center space-y-3 pt-2">
        <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex justify-between items-center">
          <span className="text-xs font-bold text-slate-500 uppercase">
            {t("tax.effective_rate", "Aliquota Effettiva")}
          </span>
          <span className="font-bold text-rose-600 dark:text-rose-400 flex items-center gap-1">
            <Percent size={14} />
            {effectiveRate}%
          </span>
        </div>
        <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex justify-between items-center">
          <span className="text-xs font-bold text-slate-500 uppercase">
            {t("tax.gross_income", "Reddito Lordo")}
          </span>
          <span className="font-bold text-slate-700 dark:text-slate-300">
            {formatCurrency(annualIncome, i18n.language)}
          </span>
        </div>
      </div>
    </WidgetCard>
  );
};

export default TaxEstimatorWidget;
