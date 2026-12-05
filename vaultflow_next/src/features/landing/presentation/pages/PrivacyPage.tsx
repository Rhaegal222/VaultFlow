"use client";

import React from "react";
import { useTranslation, Trans } from "react-i18next";

const PrivacyPage = () => {
    const { t } = useTranslation();

    return (
        <div className="container mx-auto px-4 py-20 max-w-3xl prose dark:prose-invert">
            <h1>{t('privacy.title')}</h1>
            <p className="lead">
                <Trans i18nKey="privacy.intro" />
            </p>

            <h2>{t('privacy.sec_1_title')}</h2>
            <p>
                <Trans i18nKey="privacy.sec_1_desc" components={{ bold: <strong /> }} />
            </p>

            <h2>{t('privacy.sec_2_title')}</h2>
            <p>
                <Trans i18nKey="privacy.sec_2_financial" components={{ bold: <strong /> }} />
            </p>
            <p>
                <Trans i18nKey="privacy.sec_2_sync" components={{ bold: <strong /> }} />
            </p>
            <p>
                <Trans i18nKey="privacy.sec_2_pro" components={{ bold: <strong /> }} />
            </p>

            <h2>{t('privacy.sec_3_title')}</h2>
            <p>
                {t('privacy.sec_3_desc')}
            </p>

            <h2>{t('privacy.sec_4_title')}</h2>
            <p>
                {t('privacy.sec_4_desc')}
            </p>
        </div>
    );
};

export default PrivacyPage;
