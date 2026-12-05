"use client";

import { RouteObject } from "@/core/routing";
import DashboardPage from './presentation/pages/DashboardPage';

export const dashboardRoutes: RouteObject[] = [
    {
        index: true, // Default route for /app
        element: <DashboardPage />
    }
];
