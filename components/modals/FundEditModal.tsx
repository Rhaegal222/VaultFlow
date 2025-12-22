import React, { useState, useEffect, useMemo } from "react";
import {
  Trash2,
  PiggyBank,
  Plus,
  X,
  ChevronDown,
  Target,
  Hourglass,
  Plane,
  Car,
  Shield,
  LucideIcon,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import { SinkingFund, FundSubItem, Frequency } from "../../types";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../services/financeService";
import { CURRENCIES } from "../ui/CurrencySelector";
import { useFinance } from "../../context/FinanceContext";
import { FUND_TEMPLATES } from "../../constants";
import { RecurrenceInput } from "./configuration/RecurrenceInput";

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

  // Calculate totals
  // Target = Sum of all items' nominal amounts (assuming items represent parts of the goal)
  const totalTargetAmount = useMemo(() => {
    return items.reduce((acc, item) => acc + (item.nominalAmount || 0), 0);
  }, [items]);

  // Monthly Allocation = Sum of all items' normalized monthly costs
  const totalMonthlyAllocation = useMemo(() => {
    return items.reduce((acc, item) => {
      return acc + normalizeToMonthly(item.nominalAmount || 0, item.frequency);
    }, 0);
  }, [items]);

  const handleTemplateSelect = (templateId: string) => {
    const template = Object.values(FUND_TEMPLATES).find(
      (t) => t.id === templateId
    );
    if (!template) return;

    setName(template.name);
    setIconName(template.icon);

    // Initialize items from template
    const newItems: FundSubItem[] = (template.items || []).map((tItem) => ({
      id: crypto.randomUUID(),
      label: tItem.label || "",
      nominalAmount: 0,
      frequency: "MONTHLY",
      monthlyAllocation: 0,
      isEssential: true,
    }));

    setItems(newItems);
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
      // Date removed as requested
      // deadline: undefined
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

  const IconComponent = ICON_MAP[iconName] || Target;

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="p-6 border-b border-slate-800 flex justify-between items-center bg-slate-900 sticky top-0 z-10">
          <div>
            <h2 className="text-xl font-bold text-white flex items-center gap-3">
              <span className="p-2 bg-slate-800 rounded-xl text-blue-500 border border-slate-700/50">
                <IconComponent size={24} />
              </span>
              {fund ? "Modifica Obiettivo" : "Nuovo Obiettivo"}
            </h2>
            <p className="text-slate-400 text-sm mt-1">
              Configura il tuo obiettivo e le voci di risparmio
            </p>
          </div>
          <button
            onClick={onClose}
            className="text-slate-400 hover:text-white transition-colors p-2 hover:bg-slate-800 rounded-full"
          >
            <X size={24} />
          </button>
        </div>

        {/* Scrollable Body */}
        <div className="p-6 overflow-y-auto custom-scrollbar space-y-8">
          {/* Template Selection - Only if creating new */}
          {!fund && (
            <div className="bg-gradient-to-r from-slate-800 to-slate-800/50 p-4 rounded-xl border border-slate-700/50">
              <div className="flex items-center gap-2 mb-3">
                <div className="p-1.5 bg-emerald-500/10 rounded-lg text-emerald-400">
                  <Target size={14} />
                </div>
                <label className="text-xs uppercase font-bold text-slate-300 tracking-wider">
                  Parti da un modello
                </label>
              </div>
              <div className="relative group">
                <select
                  onChange={(e) => {
                    if (e.target.value) handleTemplateSelect(e.target.value);
                    e.target.value = "";
                  }}
                  className="w-full appearance-none bg-slate-900 border border-slate-700 hover:border-emerald-500/50 rounded-lg pl-4 pr-10 py-3 text-sm text-white focus:ring-2 focus:ring-emerald-500/50 outline-none cursor-pointer transition-all shadow-sm"
                >
                  <option value="">✨ Seleziona un template veloce...</option>
                  {Object.values(FUND_TEMPLATES).map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.name}
                    </option>
                  ))}
                </select>
                <ChevronDown
                  className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none group-hover:text-emerald-500 transition-colors"
                  size={16}
                />
              </div>
            </div>
          )}

          {/* Linked Asset Selection */}
          <div className="bg-slate-800/30 p-4 rounded-xl border border-slate-700/50">
            <div className="flex items-center gap-2 mb-3">
              <div className="p-1.5 bg-blue-500/10 rounded-lg text-blue-400">
                <PiggyBank size={14} />
              </div>
              <label className="text-xs uppercase font-bold text-slate-300 tracking-wider">
                Collega a Conto Reale (Opzionale)
              </label>
            </div>
            <p className="text-xs text-slate-500 mb-3">
              Se colleghi un asset, i versamenti verso questo obiettivo
              sposteranno denaro dal conto principale a questo asset.
            </p>
            <div className="relative group">
              <select
                value={linkedAssetId}
                onChange={(e) => setLinkedAssetId(e.target.value)}
                className="w-full appearance-none bg-slate-900 border border-slate-700 hover:border-blue-500/50 rounded-lg pl-4 pr-10 py-3 text-sm text-white focus:ring-2 focus:ring-blue-500/50 outline-none cursor-pointer transition-all shadow-sm"
              >
                <option value="">Nessun collegamento (Solo Virtuale)</option>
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
                className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none group-hover:text-blue-500 transition-colors"
                size={16}
              />
            </div>
          </div>

          {/* Name Input */}
          <div className="space-y-2">
            <label className="text-[10px] uppercase font-bold text-slate-400 tracking-wider ml-1">
              Nome Obiettivo
            </label>
            <div className="relative">
              <input
                autoFocus
                value={name}
                onChange={(e) => setName(e.target.value)}
                className="w-full bg-slate-800/50 border border-slate-700 rounded-xl px-5 py-4 text-xl font-bold text-white placeholder-slate-600 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-all shadow-sm"
                placeholder="es. Fondo Emergenza, Viaggio in Giappone..."
              />
            </div>
          </div>

          {/* Items List */}
          <div>
            <div className="flex justify-between items-center mb-4">
              <label className="text-[10px] uppercase font-bold text-slate-400 tracking-wider ml-1">
                Voci di Allocazione
              </label>
              <button
                onClick={() => {
                  const newItem: FundSubItem = {
                    id: crypto.randomUUID(),
                    label: "",
                    nominalAmount: 0,
                    frequency: "MONTHLY",
                    monthlyAllocation: 0,
                    isEssential: true,
                  };
                  setItems([...items, newItem]);
                }}
                className="text-xs bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg font-bold shadow-lg shadow-blue-900/20 transition-all flex items-center gap-1.5 active:scale-95 transform"
              >
                <Plus size={14} strokeWidth={3} /> AGGIUNGI VOCE
              </button>
            </div>

            <div className="space-y-3">
              {items.length === 0 && (
                <div className="text-center py-12 px-4 text-slate-500 border-2 border-dashed border-slate-800 rounded-2xl bg-slate-900/50">
                  <PiggyBank size={48} className="mx-auto mb-3 opacity-20" />
                  <p className="font-medium mb-1">Nessuna voce configurata</p>
                  <p className="text-xs text-slate-600">
                    Aggiungi voci per calcolare il tuo obiettivo
                  </p>
                </div>
              )}

              {items.map((item, index) => (
                <div
                  key={item.id}
                  className="bg-slate-800/40 p-5 rounded-2xl border border-slate-800 hover:border-slate-700 transition-colors group relative"
                >
                  <button
                    onClick={() =>
                      setItems(items.filter((i) => i.id !== item.id))
                    }
                    className="absolute top-4 right-4 text-slate-600 hover:text-rose-500 opacity-0 group-hover:opacity-100 transition-all p-1 hover:bg-rose-500/10 rounded-lg"
                    title="Rimuovi voce"
                  >
                    <Trash2 size={16} />
                  </button>

                  <div className="flex flex-col gap-4">
                    <div className="w-full pr-8">
                      <label className="text-[10px] uppercase font-bold text-slate-500 mb-1.5 block">
                        Descrizione Voce
                      </label>
                      <input
                        value={item.label}
                        onChange={(e) => {
                          const newItems = [...items];
                          newItems[index].label = e.target.value;
                          setItems(newItems);
                        }}
                        placeholder="es. Volo Aereo, Hotel..."
                        className="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2.5 text-sm text-white font-medium focus:border-blue-500 outline-none transition-colors placeholder-slate-600"
                      />
                    </div>

                    <div className="bg-slate-900/50 rounded-xl p-3 border border-slate-800/50">
                      <RecurrenceInput
                        amount={item.nominalAmount}
                        frequency={item.frequency}
                        currencySymbol={currencySymbol}
                        onChange={(updates) => {
                          const newItems = [...items];
                          if (updates.amount !== undefined)
                            newItems[index].nominalAmount = updates.amount;
                          if (updates.frequency !== undefined)
                            newItems[index].frequency = updates.frequency;
                          setItems(newItems);
                        }}
                      />
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* Footer with Stats */}
        <div className="p-6 bg-slate-900 border-t border-slate-800 shrink-0 sticky bottom-0 z-10">
          <div className="grid grid-cols-2 gap-4 mb-6">
            <div className="bg-slate-800/50 rounded-2xl p-4 border border-slate-800 flex flex-col justify-center">
              <p className="text-[10px] uppercase font-bold text-slate-500 mb-1">
                Totale Obiettivo
              </p>
              <div className="flex items-baseline gap-1">
                <p className="text-2xl font-mono font-bold text-white tracking-tight">
                  {formatCurrency(totalTargetAmount, configuration.currency)}
                </p>
              </div>
            </div>
            <div className="bg-blue-900/20 rounded-2xl p-4 border border-blue-500/30 flex flex-col justify-center relative overflow-hidden">
              <div className="absolute top-0 right-0 w-20 h-20 bg-blue-500/10 blur-2xl rounded-full -mr-10 -mt-10 pointer-events-none"></div>
              <p className="text-[10px] uppercase font-bold text-blue-400 mb-1 relative z-10">
                Accantonamento Mensile
              </p>
              <p className="text-2xl font-mono font-bold text-blue-100 relative z-10 tracking-tight">
                {formatCurrency(totalMonthlyAllocation, configuration.currency)}
              </p>
            </div>
          </div>

          <div className="flex gap-4">
            {isEditing && onDelete && (
              <button
                onClick={handleDelete}
                className="px-5 py-3.5 bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 rounded-xl font-bold transition-colors border border-rose-500/20 hover:border-rose-500/40"
                title="Elimina Obiettivo"
              >
                <Trash2 size={20} />
              </button>
            )}
            <button
              onClick={onClose}
              className="flex-1 py-3.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition-colors border border-slate-700"
            >
              Annulla
            </button>
            <button
              onClick={handleSave}
              disabled={!name}
              className={`flex-[2] py-3.5 font-bold rounded-xl transition-all shadow-lg text-white flex items-center justify-center gap-2 ${
                !name
                  ? "bg-slate-800 text-slate-500 cursor-not-allowed shadow-none border border-slate-700"
                  : "bg-blue-600 hover:bg-blue-500 shadow-blue-900/30 hover:shadow-blue-900/50 hover:scale-[1.02] transform"
              }`}
            >
              {isEditing ? "Salva Modifiche" : "Crea Obiettivo"}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default FundEditModal;
