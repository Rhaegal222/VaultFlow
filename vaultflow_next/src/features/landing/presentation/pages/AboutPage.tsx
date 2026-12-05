"use client";

import React from "react";
import { Shield, Lock } from "lucide-react";
import { useTranslation, Trans } from "react-i18next";

const AboutPage = () => {
    const { t } = useTranslation();

    return (
        <div className="container mx-auto px-4 py-20 max-w-4xl">
            <h1 className="text-4xl md:text-5xl font-black text-slate-900 dark:text-white mb-8 text-center">
                {t('about.title')}
            </h1>

            <p className="text-xl text-slate-600 dark:text-slate-400 text-center mb-16 leading-relaxed">
                <Trans i18nKey="about.intro" components={{ bold: <strong /> }} />
            </p>

            <div className="space-y-12">
                <div className="flex flex-col md:flex-row gap-8 items-start">
                    <div className="bg-emerald-100 dark:bg-emerald-900/30 p-4 rounded-xl shrink-0">
                        <Shield className="w-8 h-8 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <div>
                        <h3 className="text-2xl font-bold text-slate-900 dark:text-white mb-4">
                            {t('about.sec_1_title')}
                        </h3>
                        <p className="text-lg text-slate-600 dark:text-slate-400 leading-relaxed">
                            {t('about.sec_1_desc')}
                        </p>
                    </div>
                </div>

                <div className="flex flex-col md:flex-row gap-8 items-start">
                    <div className="bg-blue-100 dark:bg-blue-900/30 p-4 rounded-xl shrink-0">
                        <Lock className="w-8 h-8 text-blue-600 dark:text-blue-400" />
                    </div>
                    <div>
                        <h3 className="text-2xl font-bold text-slate-900 dark:text-white mb-4">
                            {t('about.sec_2_title')}
                        </h3>
                        <p className="text-lg text-slate-600 dark:text-slate-400 leading-relaxed">
                            {t('about.sec_2_desc')}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default AboutPage;
