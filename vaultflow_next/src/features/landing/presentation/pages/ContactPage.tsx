"use client";

import React from "react";
import { Mail, Github, MessageSquare } from "lucide-react";
import { useTranslation } from "react-i18next";
import Card from "@/core/ui/Card";

const ContactPage = () => {
    const { t } = useTranslation();

    return (
        <div className="container mx-auto px-4 py-20 max-w-2xl">
            <h1 className="text-4xl font-bold text-slate-900 dark:text-white mb-8 text-center">
                {t('contact.title')}
            </h1>
            <p className="text-slate-600 dark:text-slate-400 text-center mb-12">
                {t('contact.subtitle')}
            </p>

            <div className="grid gap-6">
                {/* Support Card */}
                <Card className="flex items-start gap-4">
                    <div className="bg-emerald-100 dark:bg-emerald-900/30 p-3 rounded-lg">
                        <Mail className="w-6 h-6 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <div>
                        <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-2">{t('contact.email_title')}</h3>
                        <p className="text-slate-600 dark:text-slate-400 mb-4">
                            {t('contact.email_desc')}
                        </p>
                        <a href="mailto:support@vaultflow.app" className="text-emerald-600 dark:text-emerald-400 font-bold hover:underline">
                            support@vaultflow.app
                        </a>
                    </div>
                </Card>

                {/* Community Card */}
                <Card className="flex items-start gap-4">
                    <div className="bg-purple-100 dark:bg-purple-900/30 p-3 rounded-lg">
                        <MessageSquare className="w-6 h-6 text-purple-600 dark:text-purple-400" />
                    </div>
                    <div>
                        <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-2">{t('contact.discord_title')}</h3>
                        <p className="text-slate-600 dark:text-slate-400 mb-4">
                            {t('contact.discord_desc')}
                        </p>
                        <a href="#" className="text-purple-600 dark:text-purple-400 font-bold hover:underline">
                            Unisciti al Server
                        </a>
                    </div>
                </Card>

                {/* GitHub Card */}
                <Card className="flex items-start gap-4">
                    <div className="bg-slate-100 dark:bg-slate-800 p-3 rounded-lg">
                        <Github className="w-6 h-6 text-slate-700 dark:text-slate-300" />
                    </div>
                    <div>
                        <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-2">{t('contact.github_title')}</h3>
                        <p className="text-slate-600 dark:text-slate-400 mb-4">
                            {t('contact.github_desc')}
                        </p>
                        <a href="#" className="text-slate-700 dark:text-slate-300 font-bold hover:underline">
                            GitHub Issues
                        </a>
                    </div>
                </Card>
            </div>
        </div>
    );
};

export default ContactPage;
