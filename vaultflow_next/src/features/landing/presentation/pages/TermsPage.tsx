"use client";

import React from "react";
import { useTranslation, Trans } from "react-i18next";

const TermsPage = () => {
    const { t } = useTranslation();

    return (
        <div className="container mx-auto px-4 py-20 max-w-3xl prose dark:prose-invert">
            <h1>{t('terms.title')}</h1>
            <p>
                {t('terms.intro')}
            </p>

            <h2>{t('terms.sec_1_title')}</h2>
            <p>
                {t('terms.sec_1_desc')}
            </p>

            <h2>{t('terms.sec_2_title')}</h2>
            <p className="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border-l-4 border-amber-500">
                <Trans i18nKey="terms.sec_2_warn" components={{ bold: <strong /> }} />
            </p>
            <p>
                {t('terms.sec_2_desc')}
            </p>

            <h2>{t('terms.sec_3_title')}</h2>
            <p>
                {t('terms.sec_3_desc')}
            </p>

            <h2>{t('terms.sec_4_title')}</h2>
            <p>
                {t('terms.sec_4_desc')}
            </p>
        </div>
    );
};

export default TermsPage;
