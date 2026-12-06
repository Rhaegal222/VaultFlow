"use client";

import { RouteObject } from "@/core/routing";
import TransactionsPage from './presentation/pages/Transactions';

export const transactionsRoutes: RouteObject[] = [
    {
        path: 'transactions',
        element: <TransactionsPage />
    }
];
