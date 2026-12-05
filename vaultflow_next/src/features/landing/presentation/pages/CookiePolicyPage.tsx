"use client";

import React from "react";
import { useTranslation, Trans } from "react-i18next";

const CookiePolicyPage = () => {
    const { t } = useTranslation();

    return (
        <div className="container mx-auto px-4 py-20 max-w-3xl prose dark:prose-invert">
            <h1>{t('cookies.title')}</h1>
            <p className="lead">
                {t('cookies.intro')}
            </p>

            <h2>{t('cookies.sec_1_title')}</h2>
            <p>
                {t('cookies.sec_1_desc')}
            </p>

            <h2>{t('cookies.sec_2_title')}</h2>
            <p>
                {t('cookies.sec_2_desc')}
            </p>

            <h3>{t('cookies.sec_2_tech_title')}</h3>
            <table>
                <thead>
                    <tr>
                        <th>{t('cookies.table_name')}</th>
                        <th>{t('cookies.table_purpose')}</th>
                        <th>{t('cookies.table_duration')}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>theme</code></td>
                        <td>{t('cookies.cookie_theme')}</td>
                        <td>1 {t('cookies.year')}</td>
                    </tr>
                    <tr>
                        <td><code>lang</code></td>
                        <td>{t('cookies.cookie_lang')}</td>
                        <td>1 {t('cookies.year')}</td>
                    </tr>
                    <tr>
                        <td><code>session</code></td>
                        <td>{t('cookies.cookie_session')}</td>
                        <td>{t('cookies.session_duration')}</td>
                    </tr>
                </tbody>
            </table>

            <h2>{t('cookies.sec_3_title')}</h2>
            <p>
                <Trans i18nKey="cookies.sec_3_desc" components={{ bold: <strong /> }} />
            </p>

            <h2>{t('cookies.sec_4_title')}</h2>
            <p>
                {t('cookies.sec_4_desc')}
            </p>

            <h2>{t('cookies.sec_5_title')}</h2>
            <p>
                {t('cookies.sec_5_desc')}
            </p>
        </div>
    );
};

export default CookiePolicyPage;
