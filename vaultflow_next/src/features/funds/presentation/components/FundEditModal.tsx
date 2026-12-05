"use client";

import React, { useState, useEffect, useMemo } from "react";
import {
  Trash2,
  PiggyBank,
  LucideIcon,
  Plus,
  Target,
  Hourglass,
  Plane,
  Car,
  Shield,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund, FundSubItem } from "../../domain/types";
import type { Frequency } from "@/core/domain/base";
import { formatCurrency, normalizeToMonthly } from "@services/financeService";
import CurrencySelector from "@/core/ui/CurrencySelector";
import { useFinance } from "@context/FinanceContext";
import { FUND_TEMPLATES, CURRENCIES } from "@constants";
import {
  ModalLayout,
  ModalFooter,
  Button,
  Input,
  Select,
  InputCurrency,
  SelectFrequency,
} from "@/core/ui";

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

  const templateOptions = useMemo(
    () =>
      Object.values(FUND_TEMPLATES).map((tmpl) => ({
        value: tmpl.id,
        label: tmpl.name,
      })),
    []
  );

  const assetOptions = useMemo(
    () => [
      { value: "", label: t("fundModal.no_link") },
      ...configuration.assets
        .filter((a) => a.type === "PIGGY_BANK" || a.type === "LIQUIDITY")
        .map((asset) => ({
          value: asset.id,
          label: `${asset.name} (${formatCurrency(
            asset.balance,
            configuration.currency
          )})`,
        })),
    ],
    [configuration.assets, configuration.currency, t]
  );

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
            <Select
              label={t("fundModal.template_label")}
              defaultValue=""
              onChange={(e) =>
                e.target.value && handleTemplateSelect(e.target.value)
              }
              options={templateOptions}
              placeholder="Seleziona un template..."
            />
          </div>
        )}

        {/* Linked Asset Selection */}
        <div>
          <Select
            label={t("fundModal.linked_asset_label")}
            value={linkedAssetId}
            onChange={(e) => setLinkedAssetId(e.target.value)}
            options={assetOptions}
          />
          <p className="text-xs text-slate-500 mt-2">
            {t("fundModal.linked_asset_desc")}
          </p>
        </div>

        {/* Name Input */}
        <div>
          <Input
            label={t("fundModal.name_label")}
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="es. Fondo Emergenza, Viaggio in Giappone..."
            className="text-lg font-bold"
            autoFocus
          />
        </div>

        {/* Items List */}
        <div>
          <div className="flex justify-between items-center mb-3">
            <label className="block text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider">
              {t("fundModal.items_label")}
            </label>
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
                  <Input
                    label={t("fundModal.item_desc")}
                    value={item.label}
                    onChange={(e) => {
                      const newItems = [...items];
                      newItems[index].label = e.target.value;
                      setItems(newItems);
                    }}
                    placeholder="es. Volo Aereo, Hotel..."
                  />

                  {/* Amount and Frequency */}
                  <div className="grid grid-cols-2 gap-3">
                    <InputCurrency
                      value={item.nominalAmount}
                      onChange={(val) => {
                        const newItems = [...items];
                        newItems[index].nominalAmount = val;
                        newItems[index].monthlyAllocation = normalizeToMonthly(
                          val,
                          item.frequency
                        );
                        setItems(newItems);
                      }}
                    />

                    <SelectFrequency
                      value={item.frequency}
                      onChange={(val) => {
                        const newItems = [...items];
                        newItems[index].frequency = val;
                        newItems[index].monthlyAllocation = normalizeToMonthly(
                          item.nominalAmount,
                          val
                        );
                        setItems(newItems);
                      }}
                    />
                  </div>

                  {/* Monthly allocation hint */}
                  {item.nominalAmount > 0 && item.frequency !== "MONTHLY" && (
                    <p className="text-xs text-blue-600 dark:text-blue-400 text-right font-mono">
                      ={" "}
                      {formatCurrency(
                        normalizeToMonthly(item.nominalAmount, item.frequency),
                        configuration.currency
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
