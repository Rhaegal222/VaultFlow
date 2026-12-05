"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Target } from "lucide-react";
import { Button, Input } from "../../../../core/ui";
import { PayslipSettings } from "../../domain/types";

interface TargetNetWidgetProps {
  settings: PayslipSettings | null;
  onSave: (targetNetAmount: number | null) => Promise<boolean>;
}

/**
 * Lets the user set the "target net" — e.g. a verbally-agreed salary —
 * used by rule (c) of the anomaly detector to flag months that fall
 * short of it by more than the configured threshold.
 */
const TargetNetWidget: React.FC<TargetNetWidgetProps> = ({ settings, onSave }) => {
  const { t } = useTranslation();
  const [value, setValue] = useState(
    settings?.target_net_amount ? String(settings.target_net_amount) : ""
  );
  const [saving, setSaving] = useState(false);

  const handleSave = async () => {
    setSaving(true);
    const parsed = value.trim() === "" ? null : Number(value);
    await onSave(Number.isNaN(parsed as number) ? null : parsed);
    setSaving(false);
  };

  return (
    <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
      <div className="flex items-center gap-2 mb-3">
        <Target size={20} className="text-purple-500" />
        <h3 className="text-lg font-bold text-slate-800 dark:text-white">
          {t("payslips.target_net_title", "Netto Target")}
        </h3>
      </div>
      <p className="text-sm text-slate-500 dark:text-slate-400 mb-4">
        {t(
          "payslips.target_net_hint",
          "Imposta lo stipendio netto concordato. Verrai avvisato se una busta paga si discosta oltre soglia."
        )}
      </p>
      <div className="flex items-end gap-3">
        <Input
          label={t("payslips.target_net_label", "Netto Mensile Target (€)")}
          type="number"
          step="0.01"
          value={value}
          onChange={(e) => setValue(e.target.value)}
          placeholder="es. 1800.00"
        />
        <Button onClick={handleSave} loading={saving} color="purple">
          {t("common.save", "Salva")}
        </Button>
      </div>
    </div>
  );
};

export default TargetNetWidget;
