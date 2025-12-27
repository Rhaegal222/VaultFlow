import React, { useState, useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Wallet, CalendarRange, ArrowRight } from "lucide-react";
import ModalLayout from "../../../../core/ui/ModalLayout";
import ModalFooter from "../../../../core/ui/ModalFooter";
import { Input, InputCurrency, Select, Toggle } from "../../../../core/ui";
import { useIncome } from "../../application/useIncome";
import { IncomeSource, Frequency } from "../../../../types";

interface IncomeModalProps {
  isOpen: boolean;
  onClose: () => void;
  incomeSource?: IncomeSource;
}

const IncomeModal: React.FC<IncomeModalProps> = ({
  isOpen,
  onClose,
  incomeSource,
}) => {
  const { t } = useTranslation();
  const { assets, saveIncomeSource, deleteIncomeSource } = useIncome();

  // State
  const [name, setName] = useState("");
  const [amount, setAmount] = useState(0);
  const [frequency, setFrequency] = useState<Frequency>("MONTHLY");
  const [depositAssetId, setDepositAssetId] = useState<string>("");
  const [arrivalType, setArrivalType] = useState<"fixed_date" | "date_range">(
    "fixed_date"
  );
  const [dayStart, setDayStart] = useState<number>(1);
  const [dayEnd, setDayEnd] = useState<number>(1);
  const [startDate, setStartDate] = useState<string>("");
  const [endDate, setEndDate] = useState<string>("");
  const [hasThirteenthMonth, setHasThirteenthMonth] = useState(false);
  const [hasFourteenthMonth, setHasFourteenthMonth] = useState(false);
  const [keywords, setKeywords] = useState<string>("");

  // Initialize form when opening for edit
  useEffect(() => {
    if (isOpen && incomeSource) {
      setName(incomeSource.label);
      setAmount(incomeSource.expectedAmount);
      setFrequency(incomeSource.frequency);
      setDepositAssetId(incomeSource.depositAssetId || "");

      if (incomeSource.arrivalConfig) {
        setArrivalType(incomeSource.arrivalConfig.type);
        setDayStart(incomeSource.arrivalConfig.dayStart);
        setDayEnd(
          incomeSource.arrivalConfig.dayEnd ||
            incomeSource.arrivalConfig.dayStart
        );
      } else {
        setArrivalType("fixed_date");
        setDayStart(1);
        setDayEnd(1);
      }
      setStartDate(incomeSource.startDate || "");
      setEndDate(incomeSource.endDate || "");
      setHasThirteenthMonth(incomeSource.hasThirteenthMonth || false);
      setHasFourteenthMonth(incomeSource.hasFourteenthMonth || false);
      setKeywords(incomeSource.keywords?.join(", ") || "");
    } else if (isOpen) {
      // Reset defaults for new entry
      setName("");
      setAmount(0);
      setFrequency("MONTHLY");
      setDepositAssetId("");
      setArrivalType("fixed_date");
      setDayStart(27); // Common pay day default
      setDayEnd(27);
      setStartDate("");
      setEndDate("");
      setHasThirteenthMonth(false);
      setHasFourteenthMonth(false);
      setKeywords("");
    }
  }, [isOpen, incomeSource]);

  const handleSave = () => {
    if (!name || amount <= 0) return;

    const newIncomeSource: IncomeSource = {
      id: incomeSource?.id || crypto.randomUUID(),
      label: name,
      expectedAmount: amount,
      frequency,
      isReceived: false,
      isStandard: true,
      depositAssetId: depositAssetId || undefined,
      arrivalConfig: {
        type: arrivalType,
        dayStart: Math.min(Math.max(1, dayStart), 31),
        dayEnd:
          arrivalType === "date_range"
            ? Math.min(Math.max(1, dayEnd), 31)
            : undefined,
      },

      startDate: startDate || undefined,
      endDate: endDate || undefined,
      hasThirteenthMonth,
      hasFourteenthMonth,
      keywords: keywords
        ? keywords
            .split(",")
            .map((k) => k.trim())
            .filter((k) => k)
        : [],
    };

    saveIncomeSource(newIncomeSource);
    onClose();
  };

  const handleDelete = () => {
    if (!incomeSource) return;
    if (
      confirm(
        t("common.delete_confirm", "Sei sicuro di voler eliminare questa voce?")
      )
    ) {
      deleteIncomeSource(incomeSource.id);
      onClose();
    }
  };

  // Prepare Asset Options
  const assetOptions = [
    { value: "", label: t("common.select", "-- Seleziona --") },
    ...assets.map((a) => ({
      value: a.id,
      label: a.name,
    })),
  ];

  return (
    <ModalLayout
      isOpen={isOpen}
      onClose={onClose}
      title={incomeSource ? t("income.edit_title") : t("income.add_title")}
      subtitle={t("income.modal_subtitle")}
      icon={<Wallet size={24} />}
      footer={
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          onDelete={incomeSource ? handleDelete : undefined}
          isEditing={!!incomeSource}
          isSaveDisabled={!name || amount <= 0}
          themeColor="emerald"
        />
      }
    >
      <div className="space-y-6">
        {/* Name */}
        <Input
          label={t("income.name_label")}
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder="es. Stipendio, Pensione, Affitto"
          autoFocus
        />

        {/* Amount & Frequency */}
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <InputCurrency
            label={t("income.amount_label")}
            value={amount}
            onChange={setAmount}
          />
          <Select
            label={t("income.frequency_label")}
            value={frequency}
            onChange={(e) => setFrequency(e.target.value as Frequency)}
            options={[
              { value: "MONTHLY", label: t("frequency.monthly", "Mensile") },
              { value: "ANNUAL", label: t("frequency.annual", "Annuale") },
            ]}
          />
        </div>

        {/* Amount Info */}
        {frequency === "ANNUAL" && amount > 0 && (
          <div className="text-right text-xs text-slate-500">
            ={" "}
            <span className="font-mono font-bold text-emerald-500">
              {new Intl.NumberFormat("it-IT", {
                style: "currency",
                currency: "EUR",
              }).format(amount / 12)}
            </span>{" "}
            / {t("frequency.month", "mese")}
          </div>
        )}

        {/* Keywords */}
        <Input
          label={t("income.keywords_label", "Parole Chiave Autoconfigurazione")}
          value={keywords}
          onChange={(e) => setKeywords(e.target.value)}
          placeholder="es. Tredicesima, Premio, Bonus (separate da virgola)"
        />

        <div className="space-y-1">
          <Select
            label={t("income.deposit_asset_label")}
            value={depositAssetId}
            onChange={(e) => setDepositAssetId(e.target.value)}
            options={assetOptions}
          />
          <p className="text-[10px] text-slate-500 ml-1">
            {t("income.deposit_asset_help")}
          </p>
        </div>

        {/* Arrival Configuration */}
        <div className="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl space-y-4 border border-slate-200 dark:border-slate-800">
          <div className="flex items-center gap-2 mb-2">
            <h4 className="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-2">
              <CalendarRange size={14} className="text-indigo-500" />
              {t("income.arrival_config")}
            </h4>
          </div>

          {/* Segmented Control */}
          <div className="flex p-1 bg-slate-200 dark:bg-slate-900 rounded-lg">
            <button
              onClick={() => setArrivalType("fixed_date")}
              className={`flex-1 py-1.5 text-xs font-bold rounded-md transition-all ${
                arrivalType === "fixed_date"
                  ? "bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm"
                  : "text-slate-500 hover:text-slate-700 dark:hover:text-slate-300"
              }`}
            >
              {t("income.fixed_date")}
            </button>
            <button
              onClick={() => setArrivalType("date_range")}
              className={`flex-1 py-1.5 text-xs font-bold rounded-md transition-all ${
                arrivalType === "date_range"
                  ? "bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm"
                  : "text-slate-500 hover:text-slate-700 dark:hover:text-slate-300"
              }`}
            >
              {t("income.date_range")}
            </button>
          </div>

          {/* Inputs */}
          <div className="flex items-end gap-3 animate-in fade-in slide-in-from-top-1 duration-200">
            <div className="flex-1">
              <label className="block text-[10px] uppercase font-bold text-slate-400 mb-1.5 ml-1">
                {arrivalType === "fixed_date"
                  ? t("income.day_of_month")
                  : t("income.day_start")}
              </label>
              <div className="relative">
                <input
                  type="number"
                  min={1}
                  max={31}
                  value={dayStart}
                  onChange={(e) => setDayStart(parseInt(e.target.value) || 1)}
                  className="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-center font-mono text-sm font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition-all"
                />
              </div>
            </div>

            {arrivalType === "date_range" && (
              <>
                <div className="pb-3 text-slate-400">
                  <ArrowRight size={16} />
                </div>
                <div className="flex-1 animate-in zoom-in-95 duration-200">
                  <label className="block text-[10px] uppercase font-bold text-slate-400 mb-1.5 ml-1">
                    {t("income.day_end")}
                  </label>
                  <div className="relative">
                    <input
                      type="number"
                      min={1}
                      max={31}
                      value={dayEnd}
                      onChange={(e) => setDayEnd(parseInt(e.target.value) || 1)}
                      className="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-center font-mono text-sm font-bold focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition-all"
                    />
                  </div>
                </div>
              </>
            )}
          </div>
        </div>

        {/* Validity Section */}
        <div className="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl space-y-4 border border-slate-200 dark:border-slate-800">
          <div className="flex items-center gap-2 mb-2">
            <h4 className="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-2">
              <CalendarRange size={14} className="text-emerald-500" />
              {t("income.validity_section", "Periodo di Validità")}
            </h4>
          </div>

          <div className="grid grid-cols-2 gap-4">
            <Input
              type="date"
              label={t("income.start_date", "Data Inizio")}
              value={startDate}
              onChange={(e) => setStartDate(e.target.value)}
            />
            <Input
              type="date"
              label={t("income.end_date", "Data Fine")}
              value={endDate}
              onChange={(e) => setEndDate(e.target.value)}
            />
          </div>
          <p className="text-[10px] text-slate-400">
            {t(
              "income.validity_help",
              "Opzionale. Lascia vuoto per validità illimitata."
            )}
          </p>
        </div>

        {/* Bonus Months Section */}
        <div className="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl space-y-4 border border-slate-200 dark:border-slate-800">
          <div className="flex items-center gap-2 mb-2">
            <h4 className="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-2">
              <span className="text-amber-500">★</span>
              {t("income.bonus_months", "Mensilità Aggiuntive")}
            </h4>
          </div>

          <div className="flex flex-col gap-3">
            <div className="flex items-center justify-between">
              <span className="text-sm text-slate-700 dark:text-slate-300">
                Tredicesima (Dicembre)
              </span>
              <Toggle
                checked={hasThirteenthMonth}
                onChange={setHasThirteenthMonth}
              />
            </div>
            <div className="flex items-center justify-between">
              <span className="text-sm text-slate-700 dark:text-slate-300">
                Quattordicesima (Giugno)
              </span>
              <Toggle
                checked={hasFourteenthMonth}
                onChange={setHasFourteenthMonth}
              />
            </div>
          </div>
        </div>
      </div>
    </ModalLayout>
  );
};

export default IncomeModal;
