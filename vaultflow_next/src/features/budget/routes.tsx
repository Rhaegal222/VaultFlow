"use client";

import { RouteObject } from "@/core/routing";
import BudgetPage from './presentation/pages/BudgetPage';

export const budgetRoutes: RouteObject[] = [
    {
        path: 'budget',
        element: <BudgetPage />
    }
];
