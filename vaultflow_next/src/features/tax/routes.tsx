"use client";

import { RouteObject } from "@/core/routing";
import TaxPage from './presentation/pages/TaxPage';

export const taxRoutes: RouteObject[] = [
    {
        path: 'tax',
        element: <TaxPage />
    }
];
