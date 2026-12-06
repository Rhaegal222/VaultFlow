"use client";

import { RouteObject } from "@/core/routing";
import HomePage from './presentation/pages/HomePage';
import AboutPage from './presentation/pages/AboutPage';
import AIFeaturesPage from './presentation/pages/AIFeaturesPage';
import PricingPage from './presentation/pages/PricingPage';
import FaqPage from './presentation/pages/FaqPage';
import ContactPage from './presentation/pages/ContactPage';
import PrivacyPage from './presentation/pages/PrivacyPage';
import TermsPage from './presentation/pages/TermsPage';
import CookiePolicyPage from './presentation/pages/CookiePolicyPage';
import NotFoundPage from './presentation/pages/NotFoundPage';

export const landingRoutes: RouteObject[] = [
    {
        index: true,
        element: <HomePage />
    },
    {
        path: 'about',
        element: <AboutPage />
    },
    {
        path: 'features',
        element: <AIFeaturesPage />
    },
    {
        path: 'pricing',
        element: <PricingPage />
    },
    {
        path: 'faq',
        element: <FaqPage />
    },
    {
        path: 'contact',
        element: <ContactPage />
    },
    {
        path: 'privacy',
        element: <PrivacyPage />
    },
    {
        path: 'terms',
        element: <TermsPage />
    },
    {
        path: 'cookies',
        element: <CookiePolicyPage />
    },
    {
        path: 'not-found',
        element: <NotFoundPage />
    }
];
