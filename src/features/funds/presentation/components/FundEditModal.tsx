import React, { useState, useEffect, useMemo } from "react";
import {
  Trash2,
  PiggyBank,
  Plus,
  Target,
  Hourglass,
  Plane,
  Car,
  Shield,
  LucideIcon,
  ChevronDown,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund, FundSubItem, Frequency } from "../../domain/types";
import { formatCurrency, normalizeToMonthly } from "@services/financeService";
import CurrencySelector from "@/core/ui/CurrencySelector";
import { useFinance } from "@context/FinanceContext";
import { FUND_TEMPLATES, CURRENCIES } from "@constants";
import ModalLayout from "@/core/ui/ModalLayout";
import ModalFooter from "@/core/ui/ModalFooter";
import Button from "@/core/ui/Button";

interface FundEditModalProps {
  isOpen: boolean;
  fund: SinkingFund | null;
  onClose: () => void;
  onSave: (fund: SinkingFund) => void;
  onDelete?: (fundId: string) => void;
}

const ICON_MAP: Record<string, LucideIcon> = {
  Target,
  Hourglass,
  Plane,
  Car,
  Shield,
};

const FREQUENCY_OPTIONS: { value: Frequency; label: string }[] = [
  { value: "MONTHLY", label: "Mensile" },
  { value: "QUARTERLY", label: "Trimestrale" },
  { value: "BIANNUAL", label: "Semestrale" },
  { value: "ANNUAL", label: "Annuale" },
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
  const [iconName, setIconName] = useState("Target");
  const [linkedAssetId, setLinkedAssetId] = useState("");
  const [items, setItems] = useState<FundSubItem[]>([]);

  useEffect(() => {
    if (isOpen) {
      if (fund) {
        setName(fund.name);
        setIconName(fund.icon || "Target");
        setLinkedAssetId(fund.linkedAssetId || "");
        setItems(fund.items.map((item) => ({ ...item })));
      } else {
        setName("");
        setIconName("Target");
        setLinkedAssetId("");
        setItems([]);
      }
    }
  }, [isOpen, fund]);

  const totalTargetAmount = useMemo(() => {
    return (
      Math.round(
        items.reduce((acc, item) => acc + (item.nominalAmount || 0), 0) * 100
      ) / 100
    );
  }, [items]);

  const totalMonthlyAllocation = useMemo(() => {
    return (
      Math.round(
        items.reduce(
          (acc, item) =>
            acc + normalizeToMonthly(item.nominalAmount || 0, item.frequency),
          0
        ) * 100
      ) / 100
    );
  }, [items]);

  const handleTemplateSelect = (templateId: string) => {
    const template = Object.values(FUND_TEMPLATES).find(
      (t) => t.id === templateId
    );
    if (!template) return;

    setName(template.name);
    setIconName(template.icon);
    setItems(
      (template.items || []).map((tItem) => ({
        id: crypto.randomUUID(),
        label: tItem.label || "",
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
        monthlyAllocation: 0,
        isEssential: true,
      }))
    );
  };

  const handleSave = () => {
    if (!name) return;

    const savedFund: SinkingFund = {
      id: fund?.id || crypto.randomUUID(),
      name: name.trim(),
      icon: iconName,
      currentBalance: fund?.currentBalance || 0,
      targetAmount: totalTargetAmount,
      items: items.map((item) => ({
        ...item,
        monthlyAllocation: normalizeToMonthly(
          item.nominalAmount,
          item.frequency
        ),
      })),
      linkedVehicleId: fund?.linkedVehicleId,
      linkedAssetId: linkedAssetId || undefined,
    };

    onSave(savedFund);
    onClose();
  };

  const handleDelete = () => {
    if (fund && onDelete && confirm(t("fundModal.confirm_delete"))) {
      onDelete(fund.id);
      onClose();
    }
  };

  const addItem = () => {
    setItems([
      ...items,
      {
        id: crypto.randomUUID(),
        label: "",
        nominalAmount: 0,
        frequency: "MONTHLY",
        monthlyAllocation: 0,
        isEssential: true,
      },
    ]);
  };

  const IconComponent = ICON_MAP[iconName] || Target;

  // Consistent input/select styles
  const inputClass =
    "w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-all";
  const selectClass =
    "w-full appearance-none bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 pr-10 text-slate-900 dark:text-white focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 cursor-pointer transition-all";
  const labelClass =
    "block text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider mb-2";

  return (
    <ModalLayout
      isOpen={isOpen}
      onClose={onClose}
      title={isEditing ? t("fundModal.edit_title") : t("fundModal.new_title")}
      subtitle={t("fundModal.description")}
      icon={<IconComponent size={20} />}
      size="lg"
      footer={
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          onDelete={isEditing && onDelete ? handleDelete : undefined}
          isEditing={isEditing}
          isSaveDisabled={!name}
          themeColor="blue"
          saveLabel={isEditing ? t("fundModal.save_edit") : t("fundModal.save")}
          cancelLabel={t("fundModal.cancel")}
          summary={{
            leftLabel: t("fundModal.total_target"),
            leftValue: formatCurrency(
              totalTargetAmount,
              configuration.currency
            ),
            rightLabel: t("fundModal.monthly_alloc"),
            rightValue: formatCurrency(
              totalMonthlyAllocation,
              configuration.currency
            ),
          }}
        />
      }
    >
      <div className="space-y-5">
        {/* Template Selection - Only if creating new */}
        {!fund && (
          <div>
            <label className={labelClass}>
              {t("fundModal.template_label")}
            </label>
            <div className="relative">
              <select
                onChange={(e) =>
                  e.target.value && handleTemplateSelect(e.target.value)
                }
                className={selectClass}
                defaultValue=""
              >
                <option value="">Seleziona un template...</option>
                {Object.values(FUND_TEMPLATES).map((tmpl) => (
                  <option key={tmpl.id} value={tmpl.id}>
                    {tmpl.name}
                  </option>
                ))}
              </select>
              <ChevronDown
                className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                size={16}
              />
            </div>
          </div>
        )}

        {/* Linked Asset Selection */}
        <div>
          <label className={labelClass}>
            {t("fundModal.linked_asset_label")}
          </label>
          <div className="relative">
            <select
              value={linkedAssetId}
              onChange={(e) => setLinkedAssetId(e.target.value)}
              className={selectClass}
            >
              <option value="">{t("fundModal.no_link")}</option>
              {configuration.assets
                .filter(
                  (a) => a.type === "PIGGY_BANK" || a.type === "LIQUIDITY"
                )
                .map((asset) => (
                  <option key={asset.id} value={asset.id}>
                    {asset.name} (
                    {formatCurrency(asset.balance, configuration.currency)})
                  </option>
                ))}
            </select>
            <ChevronDown
              className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
              size={16}
            />
          </div>
          <p className="text-xs text-slate-500 mt-2">
            {t("fundModal.linked_asset_desc")}
          </p>
        </div>

        {/* Name Input */}
        <div>
          <label className={labelClass}>{t("fundModal.name_label")}</label>
          <input
            type="text"
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="es. Fondo Emergenza, Viaggio in Giappone..."
            className={`${inputClass} text-lg font-bold`}
            autoFocus
          />
        </div>

        {/* Items List */}
        <div>
          <div className="flex justify-between items-center mb-3">
            <label className={labelClass}>{t("fundModal.items_label")}</label>
            <Button
              onClick={addItem}
              variant="primary"
              size="sm"
              icon={<Plus size={14} />}
            >
              {t("fundModal.add_item")}
            </Button>
          </div>

          <div className="space-y-3">
            {items.length === 0 && (
              <div className="text-center py-10 text-slate-500 border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-xl bg-slate-50 dark:bg-slate-900/30">
                <PiggyBank size={40} className="mx-auto mb-2 opacity-20" />
                <p className="text-sm">{t("fundModal.no_items")}</p>
                <p className="text-xs text-slate-500 dark:text-slate-600">
                  {t("fundModal.no_items_hint")}
                </p>
              </div>
            )}

            {items.map((item, index) => (
              <div
                key={item.id}
                className="bg-slate-50 dark:bg-slate-800/30 p-4 rounded-xl border border-slate-200 dark:border-slate-700/50 group relative"
              >
                <Button
                  onClick={() =>
                    setItems(items.filter((i) => i.id !== item.id))
                  }
                  variant="ghost"
                  size="sm"
                  icon={<Trash2 size={14} />}
                  className="absolute top-3 right-3 opacity-0 group-hover:opacity-100 text-slate-500 hover:text-rose-500"
                />

                <div className="space-y-3 pr-8">
                  {/* Item Label */}
                  <div>
                    <label className={labelClass}>
                      {t("fundModal.item_desc")}
                    </label>
                    <input
                      type="text"
                      value={item.label}
                      onChange={(e) => {
                        const newItems = [...items];
                        newItems[index].label = e.target.value;
                        setItems(newItems);
                      }}
                      placeholder="es. Volo Aereo, Hotel..."
                      className={inputClass}
                    />
                  </div>

                  {/* Amount and Frequency */}
                  <div className="grid grid-cols-2 gap-3">
                    <div className="relative">
                      <span className="absolute left-4 top-3 text-slate-400 font-medium">
                        {currencySymbol}
                      </span>
                      <input
                        type="number"
                        min="0"
                        step="0.01"
                        value={item.nominalAmount || ""}
                        onChange={(e) => {
                          const newItems = [...items];
                          newItems[index].nominalAmount = Number(
                            e.target.value
                          );
                          setItems(newItems);
                        }}
                        placeholder="0,00"
                        className={`${inputClass} pl-10 font-mono text-right`}
                      />
                    </div>
                    <div className="relative">
                      <select
                        value={item.frequency}
                        onChange={(e) => {
                          const newItems = [...items];
                          newItems[index].frequency = e.target
                            .value as Frequency;
                          setItems(newItems);
                        }}
                        className={selectClass}
                      >
                        {FREQUENCY_OPTIONS.map((opt) => (
                          <option key={opt.value} value={opt.value}>
                            {opt.label}
                          </option>
                        ))}
                      </select>
                      <ChevronDown
                        className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                        size={16}
                      />
                    </div>
                  </div>

                  {/* Monthly allocation hint */}
                  {item.nominalAmount > 0 && item.frequency !== "MONTHLY" && (
                    <p className="text-xs text-blue-600 dark:text-blue-400 text-right font-mono">
                      ={" "}
                      {formatCurrency(
                        normalizeToMonthly(item.nominalAmount, item.frequency),
                        i18n.language
                      )}{" "}
                      / {t("funds.monthly")}
                    </p>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>
    </ModalLayout>
  );
};

export default FundEditModal;
