"use client";

import React, { useState } from 'react';
import { Link, useNavigate } from "@/core/routing";
import { useTranslation } from 'react-i18next';
import { useAuth } from '../../application/useAuth';
import AuthLayout from '../components/AuthLayout';
import { Button, Input } from '@/core/ui'; // Assuming these exist in core/ui
import { ArrowLeft, Loader2 } from 'lucide-react';

const LoginPage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();
    const { login, isLoading, error } = useAuth();

    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        const success = await login(email, password);
        if (success) {
            navigate('/app');
        }
    };

    return (
        <AuthLayout
            title={t('auth.login.title')}
            subtitle={t('auth.login.subtitle')}
        >
            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="space-y-4">
                    <div>
                        <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {t('auth.login.email_label')}
                        </label>
                        <Input
                            type="email"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            required
                            placeholder="name@example.com"
                            className="bg-slate-50 dark:bg-slate-950"
                        />
                    </div>

                    <div>
                        <div className="flex justify-between items-center mb-1.5">
                            <label className="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                {t('auth.login.password_label')}
                            </label>
                            <Link to="/forgot-password" className="text-sm font-medium text-emerald-600 hover:text-emerald-500">
                                {t('auth.login.forgot_password')}
                            </Link>
                        </div>
                        <Input
                            type="password"
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            required
                            className="bg-slate-50 dark:bg-slate-950"
                        />
                    </div>
                </div>

                {error && (
                    <div className="p-3 rounded-lg bg-rose-50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400 text-sm font-medium">
                        {error}
                    </div>
                )}

                <Button
                    type="submit"
                    className="w-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 hover:opacity-90 py-6"
                    disabled={isLoading}
                >
                    {isLoading ? <Loader2 className="w-5 h-5 animate-spin" /> : t('auth.login.submit_btn')}
                </Button>

                <div className="space-y-4 pt-2">
                    <div className="relative">
                        <div className="absolute inset-0 flex items-center">
                            <span className="w-full border-t border-slate-200 dark:border-slate-800" />
                        </div>
                    </div>

                    <div className="text-center text-sm">
                        <span className="text-slate-500 dark:text-slate-400">{t('auth.login.no_account')} </span>
                        <Link to="/register" className="font-bold text-emerald-600 hover:text-emerald-500 transition-colors">
                            {t('auth.login.register_link')}
                        </Link>
                    </div>

                    <button
                        type="button"
                        onClick={() => navigate('/app')}
                        className="w-full flex items-center justify-center gap-2 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 transition-colors py-2"
                    >
                        <ArrowLeft size={16} /> {t('auth.login.guest_link')}
                    </button>
                </div>
            </form>
        </AuthLayout>
    );
};

export default LoginPage;
