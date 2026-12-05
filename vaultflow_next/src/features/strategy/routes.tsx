"use client";

import { RouteObject } from "@/core/routing";
import StrategyPage from './presentation/pages/StrategyPage';

export const strategyRoutes: RouteObject[] = [
    {
        path: 'strategy',
        element: <StrategyPage />
    }
];
