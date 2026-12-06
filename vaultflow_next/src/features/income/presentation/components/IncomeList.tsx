"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { Plus } from "lucide-react";
import { IncomeSource } from "../../../../types";
import { EmptyState, Button } from "../../../../core/ui";
import IncomeCard from "./IncomeCard";

interface IncomeListProps {
  incomes: IncomeSource[];
  onEdit: (income: IncomeSource) => void;
  onAdd: () => void;
}

const IncomeList: React.FC<IncomeListProps> = ({ incomes, onEdit, onAdd }) => {
  const { t } = useTranslation();

  if (incomes.length === 0) {
    return (
      <EmptyState
        message={`${t(
          "income.empty_state",
          "Nessuna entrata configurata"
        )}. ${t(
          "income.empty_action",
          "Aggiungi la tua prima fonte di reddito per iniziare."
        )}`}
        action={
          <Button onClick={onAdd} variant="primary" icon={<Plus size={18} />}>
            {t("income.add", "Aggiungi Entrata")}
          </Button>
        }
      />
    );
  }

  return (
    <div className="space-y-4">
      {incomes.map((income) => (
        <IncomeCard
          key={income.id}
          income={income}
          onEdit={() => onEdit(income)}
        />
      ))}
    </div>
  );
};

export default IncomeList;
