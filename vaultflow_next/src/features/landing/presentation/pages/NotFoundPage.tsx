"use client";

import React from "react";
import { Link, useNavigate } from "@/core/routing";
import { SearchX } from "lucide-react";
import { useTranslation } from "react-i18next";
import Button from "@/core/ui/Button";

const NotFoundPage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();

    return (
        <div className="container mx-auto px-4 py-32 flex flex-col items-center text-center">
            <div className="bg-slate-100 dark:bg-slate-800 p-6 rounded-full mb-8">
                <SearchX className="w-16 h-16 text-slate-400" />
            </div>

            <h1 className="text-6xl font-black text-slate-900 dark:text-white mb-4">404</h1>
            <h2 className="text-2xl font-bold text-slate-700 dark:text-slate-300 mb-6">
                {t('not_found.title')}
            </h2>

            <p className="text-lg text-slate-600 dark:text-slate-400 max-w-md mb-10">
                {t('not_found.desc')}
            </p>

            <Button
                color="emerald"
                onClick={() => navigate('/')}
                size="lg"
            >
                {t('not_found.back')}
            </Button>
        </div>
    );
};

export default NotFoundPage;
