"use client";

import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from "@/core/routing";
import { Mail, Loader2, ArrowLeft } from 'lucide-react';
import { Button, Input } from '@/core/ui';
import { useAuth } from '../../application/useAuth';
import AuthLayout from '../components/AuthLayout';

const ForgotPasswordPage = () => {
    const { t } = useTranslation();
    const { resetPassword, isLoading, error } = useAuth();
    const [email, setEmail] = useState('');
    const [isSent, setIsSent] = useState(false);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!email) return;

        const success = await resetPassword(email);
        if (success) {
            setIsSent(true);
        }
    };

    return (
        <AuthLayout
            title={t('auth.forgot_password.title')}
            subtitle={t('auth.forgot_password.subtitle')}
        >
            {!isSent ? (
                <form onSubmit={handleSubmit} className="space-y-6">
                    <div>
                        <Input
                            type="email"
                            placeholder={t('auth.forgot_password.email_placeholder')}
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            label={t('auth.forgot_password.email_label')}
                            required
                        />
                        {error && (
                            <p className="mt-2 text-sm text-red-500 text-center">
                                {error}
                            </p>
                        )}
                    </div>

                    <Button
                        fullWidth
                        size="lg"
                        disabled={!email || isLoading}
                        type="submit"
                        className="bg-blue-600 hover:bg-blue-700 text-white"
                    >
                        {isLoading ? <Loader2 className="animate-spin" /> : t('auth.forgot_password.submit_btn')}
                    </Button>
                </form>
            ) : (
                <div className="text-center space-y-6">
                    <div className="p-4 bg-green-50 dark:bg-green-900/20 text-green-800 dark:text-green-200 rounded-lg flex items-center gap-3">
                        <Mail className="w-5 h-5 flex-shrink-0" />
                        <p className="text-sm">{t('auth.forgot_password.success_message', { email })}</p>
                    </div>
                    <Button
                        variant="secondary"
                        fullWidth
                        onClick={() => setIsSent(false)}
                    >
                        {t('auth.forgot_password.resend_btn')}
                    </Button>
                </div>
            )}

            <div className="mt-8 text-center pt-4 border-t border-slate-100 dark:border-slate-800">
                <Link to="/login" className="inline-flex items-center text-sm font-medium text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors">
                    <ArrowLeft className="w-4 h-4 mr-2" />
                    {t('auth.forgot_password.back_to_login')}
                </Link>
            </div>
        </AuthLayout>
    );
};

export default ForgotPasswordPage;
