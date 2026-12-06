"use client";

import React, { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { Target, Sparkles } from "lucide-react";
import { FinancialGoal } from "../../../domain/types";
import { useGoals } from "../../../application/useGoals";
import { formatCurrency } from "../../../../../shared/utils";
import {
  ModalLayout,
  ModalFooter,
  Button,
  Input,
  InputCurrency,
  DatePicker,
} from "@/core/ui";

interface GoalEditModalProps {
  isOpen: boolean;
  goal: FinancialGoal | null;
  onClose: () => void;
}

/**
 * Create/edit a financial goal. Prefills the starting balance from the
 * app's existing net-worth computation (useGoals().suggestedStartingBalance)
 * so the user isn't forced to re-enter a number that's already tracked.
 */
const GoalEditModal: React.FC<GoalEditModalProps> = ({
  isOpen,
  goal,
  onClose,
}) => {
  const { t, i18n } = useTranslation();
  const { saveGoal, deleteGoal, suggestedStartingBalance } = useGoals();
  const isEditing = !!goal;

  const [name, setName] = useState("");
  const [targetAmount, setTargetAmount] = useState(0);
  const [targetDate, setTargetDate] = useState("");
  const [startingBalance, setStartingBalance] = useState(0);

  useEffect(() => {
    if (isOpen) {
      if (goal) {
        setName(goal.name);
        setTargetAmount(goal.targetAmount);
        setTargetDate(goal.targetDate || "");
        setStartingBalance(goal.startingBalance);
      } else {
        setName("");
        setTargetAmount(0);
        setTargetDate("");
        setStartingBalance(suggestedStartingBalance);
      }
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isOpen, goal]);

  const handleSave = () => {
    if (!name) return;

    const savedGoal: FinancialGoal = {
      id: goal?.id || crypto.randomUUID(),
      name: name.trim(),
      targetAmount,
      targetDate: targetDate || undefined,
      startingBalance,
      scenarios: goal?.scenarios || [],
      createdAt: goal?.createdAt,
    };

    saveGoal(savedGoal);
    onClose();
  };

  const handleDelete = () => {
    if (goal && confirm(t("funds.goals.confirm_delete"))) {
      deleteGoal(goal.id);
      onClose();
    }
  };

  return (
    <ModalLayout
      isOpen={isOpen}
      onClose={onClose}
      title={
        isEditing ? t("funds.goals.edit_title") : t("funds.goals.new_title")
      }
      subtitle={t("funds.goals.description")}
      icon={<Target size={20} />}
      size="md"
      footer={
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          onDelete={isEditing ? handleDelete : undefined}
          isEditing={isEditing}
          isSaveDisabled={!name}
          themeColor="blue"
          saveLabel={
            isEditing ? t("funds.goals.save_edit") : t("funds.goals.save")
          }
          cancelLabel={t("fundModal.cancel")}
          summary={{
            leftLabel: t("funds.goals.starting_balance"),
            leftValue: formatCurrency(startingBalance, i18n.language),
            rightLabel: t("funds.target"),
            rightValue: formatCurrency(targetAmount, i18n.language),
          }}
        />
      }
    >
      <div className="space-y-5">
        <Input
          label={t("funds.goals.name_label")}
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder={t("funds.goals.name_placeholder")}
          className="text-lg font-bold"
          autoFocus
        />

        <InputCurrency
          label={t("funds.goals.target_amount_label")}
          value={targetAmount}
          onChange={setTargetAmount}
        />

        <DatePicker
          label={t("funds.goals.target_date_label")}
          value={targetDate}
          onChange={setTargetDate}
        />

        <div>
          <div className="flex items-center justify-between mb-2">
            <label className="block text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider">
              {t("funds.goals.starting_balance")}
            </label>
            <Button
              variant="ghost"
              size="sm"
              icon={<Sparkles size={12} />}
              onClick={() => setStartingBalance(suggestedStartingBalance)}
            >
              {t("funds.goals.use_current_balance")}
            </Button>
          </div>
          <InputCurrency value={startingBalance} onChange={setStartingBalance} />
          <p className="text-xs text-slate-500 mt-2">
            {t("funds.goals.starting_balance_hint", {
              amount: formatCurrency(suggestedStartingBalance, i18n.language),
            })}
          </p>
        </div>
      </div>
    </ModalLayout>
  );
};

export default GoalEditModal;
