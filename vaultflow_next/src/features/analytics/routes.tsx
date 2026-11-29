"use client";

import { RouteObject } from "@/core/routing";
import AnalyticsPage from './presentation/pages/AnalyticsPage';

export const analyticsRoutes: RouteObject[] = [
    {
        path: 'analytics',
        element: <AnalyticsPage />
    }
];
