"use client";

import { RouteObject } from "@/core/routing";
import IncomePage from './presentation/pages/Income';

export const incomeRoutes: RouteObject[] = [
    {
        path: 'income',
        element: <IncomePage />
    }
];
