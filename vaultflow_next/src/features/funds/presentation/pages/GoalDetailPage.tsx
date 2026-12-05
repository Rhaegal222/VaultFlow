"use client";

import React, { useMemo, useState } from "react";
import { useNavigate, useParams } from "@/core/routing";
import { useTranslation } from "react-i18next";
import { ArrowLeft, Plus, Target, Pencil } from "lucide-react";
import { useGoals } from "../../application/useGoals";
import { GoalScenario } from "../../domain/types";
import { DEFAULT_HORIZON_MONTHS } from "../../domain/goalProjection";
import { formatCurrency } from "../../../../shared/utils";
import ScenarioCard from "../components/goals/ScenarioCard";
import ScenarioComparisonChart from "../components/goals/ScenarioComparisonChart";
import ScenarioComparisonTable from "../components/goals/ScenarioComparisonTable";
import GoalEditModal from "../components/goals/GoalEditModal";
import { Button, FeatureHeader, EmptyState } from "@/core/ui";

const MAX_SCENARIOS = 4;

const GoalDetailPage: React.FC = () => {
  const { goalId } = useParams<{ goalId: string }>();
  const navigate = useNavigate();
  const { t, i18n } = useTranslation();
  const { getGoalById, getProjection, saveScenario, deleteScenario } =
    useGoals();

  const [horizonMonths, setHorizonMonths] = useState(DEFAULT_HORIZON_MONTHS);
  const [showEditModal, setShowEditModal] = useState(false);

  const goal = goalId ? getGoalById(goalId) : undefined;

  const projection = useMemo(
    () => (goal ? getProjection(goal.id, horizonMonths) : null),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [goal, horizonMonths]
  );

  if (!goal) {
    return (
      <EmptyState
        icon={<Target size={40} />}
        message={t("funds.goals.not_found")}
        action={
          <Button variant="primary" onClick={() => navigate("/app/funds")}>
            {t("funds.goals.back_to_funds")}
          </Button>
        }
      />
    );
  }

  const addScenario = () => {
    if (goal.scenarios.length >= MAX_SCENARIOS) return;
    const newScenario: GoalScenario = {
      id: crypto.randomUUID(),
      name: `${t("funds.goals.scenario_default_name")} ${
        goal.scenarios.length + 1
      }`,
      monthlyIncome: 0,
      monthlyFixedExpenses: 0,
      oneTimeCosts: [],
    };
    saveScenario(goal.id, newScenario);
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      <button
        onClick={() => navigate("/app/funds")}
        className="flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800 dark:hover:text-white transition-colors"
      >
        <ArrowLeft size={16} />
        {t("funds.goals.back_to_funds")}
      </button>

      <FeatureHeader
        icon={<Target size={24} />}
        title={goal.name}
        subtitle={t("funds.goals.detail_subtitle", {
          starting: formatCurrency(goal.startingBalance, i18n.language),
          target: formatCurrency(goal.targetAmount, i18n.language),
        })}
        color="blue"
        actions={
          <div className="flex gap-2">
            <Button
              variant="secondary"
              size="md"
              icon={<Pencil size={16} />}
              onClick={() => setShowEditModal(true)}
            >
              {t("funds.goals.edit_goal")}
            </Button>
            <Button
              variant="primary"
              size="md"
              icon={<Plus size={16} />}
              disabled={goal.scenarios.length >= MAX_SCENARIOS}
              onClick={addScenario}
            >
              {t("funds.goals.add_scenario")}
            </Button>
          </div>
        }
      />

      {/* Scenario editors */}
      {goal.scenarios.length === 0 ? (
        <div className="text-center py-16 bg-white dark:bg-slate-900 border border-dashed border-slate-200 dark:border-slate-700 rounded-2xl">
          <Target
            className="mx-auto mb-4 text-slate-300 dark:text-slate-700"
            size={56}
          />
          <p className="text-slate-500 dark:text-slate-400 mb-4">
            {t("funds.goals.no_scenarios")}
          </p>
          <Button
            variant="ghost"
            icon={<Plus size={16} />}
            onClick={addScenario}
          >
            {t("funds.goals.add_scenario")}
          </Button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {goal.scenarios.map((scenario) => (
            <ScenarioCard
              key={scenario.id}
              scenario={scenario}
              onChange={(updated) => saveScenario(goal.id, updated)}
              onDelete={() => deleteScenario(goal.id, scenario.id)}
            />
          ))}
        </div>
      )}

      {/* Comparison chart + table */}
      {projection && projection.scenarios.length > 0 && (
        <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 space-y-6">
          <div className="flex items-center justify-between">
            <h3 className="font-bold text-slate-800 dark:text-white">
              {t("funds.goals.comparison_title")}
            </h3>
            <div className="flex items-center gap-2 text-xs">
              <label className="text-slate-500">
                {t("funds.goals.horizon_label")}
              </label>
              <select
                value={horizonMonths}
                onChange={(e) => setHorizonMonths(parseInt(e.target.value, 10))}
                className="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900"
              >
                {[6, 12, 18, 24].map((m) => (
                  <option key={m} value={m}>
                    {m} {t("funds.monthly")}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <ScenarioComparisonChart projection={projection} />
          <ScenarioComparisonTable projection={projection} />
        </div>
      )}

      <GoalEditModal
        isOpen={showEditModal}
        goal={goal}
        onClose={() => setShowEditModal(false)}
      />
    </div>
  );
};

export default GoalDetailPage;
