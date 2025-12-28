import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Plus, CreditCard, Trash2, Calendar, ChevronDown } from "lucide-react";
import { useDebt } from "../../application/useDebt";
import { formatCurrency } from "../../../../shared/utils";
import { Button, ModalLayout, FeatureHeader } from "../../../../core/ui";
import {
  DebtItem,
  DebtType,
  BnplProvider,
  InstallmentPlan,
} from "../../domain/types";

const DebtPage = () => {
  const { debts, addDebt, deleteDebt, recordPayment } = useDebt();
  const { t, i18n } = useTranslation();
  const [isModalOpen, setIsModalOpen] = useState(false);

  // Form State
  const [name, setName] = useState("");
  const [amount, setAmount] = useState("");
  const [type, setType] = useState<DebtType>("BNPL");
  const [provider, setProvider] = useState<BnplProvider>("PAYPAL");

  const handleAdd = () => {
    const totalAmount = parseFloat(amount);
    if (!name || isNaN(totalAmount)) return;

    let plan: InstallmentPlan | undefined;

    // Auto-calculate logic for BNPL
    if (type === "BNPL") {
      let installments = 3;
      if (provider === "KLARNA") installments = 3; // Typically 3
      if (provider === "SCALAPAY") installments = 3;

      const amountPerInstallment = totalAmount / installments;
      const today = new Date();

      plan = {
        totalInstallments: installments,
        paidInstallments: 1, // Usually first one is paid immediately
        amountPerInstallment,
        frequency: "MONTHLY",
        startDate: today.toISOString(),
        nextPaymentDate: new Date(
          today.setMonth(today.getMonth() + 1)
        ).toISOString(),
      };
    }

    addDebt(
      name,
      type,
      totalAmount,
      type === "BNPL" ? provider : undefined,
      plan
    );
    setIsModalOpen(false);
    resetForm();
  };

  const resetForm = () => {
    setName("");
    setAmount("");
    setType("BNPL");
  };

  return (
    <div className="space-y-8 animate-fade-in pb-24">
      {/* Header */}
      <FeatureHeader
        icon={<CreditCard size={24} />}
        title={t("debt.title", "Gestione Rate")}
        subtitle={t("debt.subtitle", "Traccia prestiti e pagamenti rateali")}
        color="rose"
        actions={
          <Button onClick={() => setIsModalOpen(true)}>
            <Plus size={20} className="mr-2" />
            {t("debt.add", "Aggiungi")}
          </Button>
        }
      />

      {/* List */}
      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        {debts.map((debt) => (
          <div
            key={debt.id}
            className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm relative group"
          >
            <button
              onClick={() => deleteDebt(debt.id)}
              className="absolute top-4 right-4 text-slate-300 hover:text-red-500 transition-colors opacity-0 group-hover:opacity-100"
            >
              <Trash2 size={16} />
            </button>

            <div className="flex items-center gap-3 mb-4">
              <div className="p-3 bg-amber-100 dark:bg-amber-900/30 rounded-xl text-amber-600 dark:text-amber-400">
                <CreditCard size={20} />
              </div>
              <div>
                <h3 className="font-bold text-slate-800 dark:text-white">
                  {debt.name}
                </h3>
                <span className="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500">
                  {debt.type === "BNPL" ? debt.provider : debt.type}
                </span>
              </div>
            </div>

            <div className="space-y-4">
              <div className="flex justify-between items-end">
                <span className="text-sm text-slate-500">Residuo</span>
                <span className="text-xl font-bold text-slate-900 dark:text-white">
                  {formatCurrency(debt.remainingAmount, i18n.language)}
                </span>
              </div>

              {debt.installmentPlan && (
                <div className="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg space-y-2">
                  <div className="flex justify-between text-sm">
                    <span className="text-slate-500">Rata</span>
                    <span className="font-medium">
                      {formatCurrency(
                        debt.installmentPlan.amountPerInstallment,
                        i18n.language
                      )}
                    </span>
                  </div>
                  <div className="flex justify-between text-sm">
                    <span className="text-slate-500">Stato</span>
                    <span className="font-medium">
                      {debt.installmentPlan.paidInstallments}/
                      {debt.installmentPlan.totalInstallments}
                    </span>
                  </div>
                  <div className="flex justify-between text-xs text-slate-400 pt-1 border-t border-slate-200 dark:border-slate-700">
                    <span className="flex items-center gap-1">
                      <Calendar size={10} /> Prox.
                    </span>
                    <span>
                      {new Date(
                        debt.installmentPlan.nextPaymentDate
                      ).toLocaleDateString()}
                    </span>
                  </div>
                </div>
              )}
            </div>
          </div>
        ))}
      </div>

      <ModalLayout
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title={t("debt.add_modal_title", "Nuovo Impegno")}
      >
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
              Nome
            </label>
            <input
              type="text"
              className="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-500"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="es. Acquisto iPhone"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
              Importo Totale
            </label>
            <input
              type="number"
              className="w-full bg-slate-50 dark:bg-slate-800 border-none rounded-lg p-3 outline-none focus:ring-2 focus:ring-amber-500"
              value={amount}
              onChange={(e) => setAmount(e.target.value)}
              placeholder="0.00"
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                Tipo
              </label>
              <div className="relative">
                <select
                  className="appearance-none w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 pr-10 text-sm outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 hover:border-slate-400 dark:hover:border-slate-600 transition-all cursor-pointer"
                  value={type}
                  onChange={(e) => setType(e.target.value as DebtType)}
                >
                  <option value="BNPL">Buy Now Pay Later</option>
                  <option value="LOAN">Prestito Personale</option>
                  <option value="MORTGAGE">Mutuo</option>
                </select>
                <ChevronDown
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                  size={16}
                />
              </div>
            </div>
            {type === "BNPL" && (
              <div>
                <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                  Provider
                </label>
                <div className="relative">
                  <select
                    className="appearance-none w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 pr-10 text-sm outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 hover:border-slate-400 dark:hover:border-slate-600 transition-all cursor-pointer"
                    value={provider}
                    onChange={(e) =>
                      setProvider(e.target.value as BnplProvider)
                    }
                  >
                    <option value="PAYPAL">PayPal</option>
                    <option value="KLARNA">Klarna</option>
                    <option value="SCALAPAY">Scalapay</option>
                  </select>
                  <ChevronDown
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                    size={16}
                  />
                </div>
              </div>
            )}
          </div>
          <Button className="w-full mt-4" onClick={handleAdd}>
            Salva
          </Button>
        </div>
      </ModalLayout>
    </div>
  );
};

export default DebtPage;
