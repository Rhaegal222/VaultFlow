"use client";

import { RouteObject } from "@/core/routing";
import AssetsPage from './presentation/pages/AssetsPage';

export const assetsRoutes: RouteObject[] = [
    {
        path: 'assets',
        element: <AssetsPage />
    }
];
