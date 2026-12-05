"use client";

import React from "react";
import { Globe } from "lucide-react";
import { useTranslation } from "react-i18next";

const LanguageToggle = () => {
    const { i18n } = useTranslation();
    const currentLang = i18n.language;

    const toggleLanguage = () => {
        const newLang = currentLang === 'it' ? 'en' : 'it';
        i18n.changeLanguage(newLang);
        localStorage.setItem('language', newLang);
    };

    return (
        <button
            onClick={toggleLanguage}
            className="bg-white dark:bg-slate-900 p-2 rounded-full border border-slate-200 dark:border-slate-800 hover:text-slate-900 dark:hover:text-white text-slate-500 dark:text-slate-400 transition-colors duration-300 flex items-center justify-center gap-1"
            aria-label="Toggle Language"
            title={currentLang === 'it' ? 'Switch to English' : 'Passa a Italiano'}
        >
            <Globe size={18} />
            <span className="text-xs font-bold uppercase">{currentLang}</span>
        </button>
    );
};

export default LanguageToggle;
