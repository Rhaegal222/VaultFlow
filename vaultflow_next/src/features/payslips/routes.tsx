"use client";

import { RouteObject } from "@/core/routing";
import PayslipsPage from './presentation/pages/PayslipsPage';

export const payslipsRoutes: RouteObject[] = [
    {
        path: 'payslips',
        element: <PayslipsPage />
    }
];
