"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Target, Plus } from "lucide-react";
import { useGoals } from "../../../application/useGoals";
import GoalCard from "./GoalCard";
import GoalEditModal from "./GoalEditModal";
import { Button } from "@/core/ui";

/**
 * "Financial Goals" section embedded in the Funds page: reusable goal +
 * scenario comparison for big decisions (e.g. "buy a car and see when the
 * emergency fund refills above €10,000 under each option").
 */
const GoalsSection: React.FC = () => {
  const { t } = useTranslation();
  const { goals } = useGoals();
  const [showModal, setShowModal] = useState(false);

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-2">
          <Target size={18} className="text-blue-500" />
          <h3 className="font-bold text-slate-800 dark:text-white">
            {t("funds.goals.section_title")}
          </h3>
        </div>
        <Button
          variant="secondary"
          size="sm"
          icon={<Plus size={14} />}
          onClick={() => setShowModal(true)}
        >
          {t("funds.goals.add_goal")}
        </Button>
      </div>

      {goals.length > 0 ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          {goals.map((goal) => (
            <GoalCard key={goal.id} goal={goal} />
          ))}
        </div>
      ) : (
        <div className="text-center py-10 bg-white dark:bg-slate-900 border border-dashed border-slate-200 dark:border-slate-700 rounded-2xl">
          <Target
            className="mx-auto mb-3 text-slate-300 dark:text-slate-700"
            size={40}
          />
          <p className="text-slate-500 dark:text-slate-400 text-sm mb-4">
            {t("funds.goals.no_goals")}
          </p>
          <Button
            variant="ghost"
            size="sm"
            icon={<Plus size={14} />}
            onClick={() => setShowModal(true)}
          >
            {t("funds.goals.add_goal")}
          </Button>
        </div>
      )}

      <GoalEditModal
        isOpen={showModal}
        goal={null}
        onClose={() => setShowModal(false)}
      />
    </div>
  );
};

export default GoalsSection;
