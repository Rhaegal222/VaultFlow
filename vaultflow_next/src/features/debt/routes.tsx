"use client";

import { RouteObject } from "@/core/routing";
import DebtPage from './presentation/pages/DebtPage';

export const debtRoutes: RouteObject[] = [
    {
        path: 'debt',
        element: <DebtPage />
    }
];
