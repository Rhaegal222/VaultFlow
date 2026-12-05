"use client";

import { RouteObject } from "@/core/routing";
import GaragePage from './presentation/pages/GaragePage';

export const garageRoutes: RouteObject[] = [
    {
        path: 'garage',
        element: <GaragePage />
    }
];
