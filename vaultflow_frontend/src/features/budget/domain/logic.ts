import { normalizeToMonthly } from "../../../shared/utils";
import { BudgetCategory, SubscriptionItem } from "./types";

export const calculateTotalVariableMonthly = (
  categories: BudgetCategory[]
): number => {
  return categories.reduce(
    (acc, cat) => acc + normalizeToMonthly(cat.amount, cat.frequency),
    0
  );
};

export const calculateTotalSubsMonthly = (
  subscriptions: SubscriptionItem[]
): number => {
  return subscriptions.reduce(
    (acc, sub) => acc + normalizeToMonthly(sub.cost, sub.frequency),
    0
  );
};
