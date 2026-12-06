"use client";

import { RouteObject } from "@/core/routing";
import LoginPage from './presentation/pages/LoginPage';
import RegisterPage from './presentation/pages/RegisterPage';
import TwoFactorPage from './presentation/pages/TwoFactorPage';
import ForgotPasswordPage from './presentation/pages/ForgotPasswordPage';

export const authRoutes: RouteObject[] = [
    {
        path: '/login',
        element: <LoginPage />
    },
    {
        path: '/register',
        element: <RegisterPage />
    },
    {
        path: '/2fa',
        element: <TwoFactorPage />
    },
    {
        path: '/forgot-password',
        element: <ForgotPasswordPage />
    }
];
