"use client";

import React, { useState } from 'react';
import { Link, useNavigate } from "@/core/routing";
import { useTranslation } from 'react-i18next';
import { useAuth } from '../../application/useAuth';
import AuthLayout from '../components/AuthLayout';
import { Button, Input } from '@/core/ui';
import { Loader2, Sparkles } from 'lucide-react';

const RegisterPage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();
    const { register, isLoading, error } = useAuth();

    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [confirmPassword, setConfirmPassword] = useState('');
    const [localError, setLocalError] = useState<string | null>(null);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setLocalError(null);

        if (password !== confirmPassword) {
            setLocalError(t('auth.errors.password_mismatch'));
            return;
        }

        if (password.length < 8) {
            setLocalError(t('auth.errors.password_short'));
            return;
        }

        const success = await register(email, password);
        if (success) {
            navigate('/app');
        }
    };

    return (
        <AuthLayout
            title={t('auth.register.title')}
            subtitle={t('auth.register.subtitle')}
        >
            <form onSubmit={handleSubmit} className="space-y-6">
                {/* Value Prop Banner */}
                <div className="bg-emerald-50 dark:bg-emerald-900/10 p-4 rounded-xl border border-emerald-100 dark:border-emerald-900/30 flex gap-3">
                    <div className="shrink-0 w-8 h-8 bg-emerald-100 dark:bg-emerald-900/40 rounded-full flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                        <Sparkles size={16} />
                    </div>
                    <div>
                        <h4 className="text-sm font-bold text-emerald-900 dark:text-emerald-100">Plus AI Trial</h4>
                        <p className="text-xs text-emerald-700 dark:text-emerald-400/90 leading-relaxed mt-0.5">
                            Registrati gratis e ricevi 10 messaggi AI mensili per provare il caricamento rapido.
                        </p>
                    </div>
                </div>

                <div className="space-y-4">
                    <div>
                        <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {t('auth.register.name_label')}
                        </label>
                        <Input
                            type="text"
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            placeholder="Mario Rossi"
                            className="bg-slate-50 dark:bg-slate-950"
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {t('auth.register.email_label')}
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
                        <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {t('auth.register.password_label')}
                        </label>
                        <Input
                            type="password"
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            required
                            className="bg-slate-50 dark:bg-slate-950"
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {t('auth.register.confirm_password_label')}
                        </label>
                        <Input
                            type="password"
                            value={confirmPassword}
                            onChange={(e) => setConfirmPassword(e.target.value)}
                            required
                            className="bg-slate-50 dark:bg-slate-950"
                        />
                    </div>
                </div>

                {(error || localError) && (
                    <div className="p-3 rounded-lg bg-rose-50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400 text-sm font-medium">
                        {localError || error}
                    </div>
                )}

                <div className="space-y-4">
                    <p className="text-xs text-slate-500 dark:text-slate-400 text-center px-4">
                        {t('auth.register.terms_agreement')}
                    </p>

                    <Button
                        type="submit"
                        className="w-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 hover:opacity-90 py-6"
                        disabled={isLoading}
                    >
                        {isLoading ? <Loader2 className="w-5 h-5 animate-spin" /> : t('auth.register.submit_btn')}
                    </Button>
                </div>

                <div className="text-center text-sm pt-2">
                    <span className="text-slate-500 dark:text-slate-400">{t('auth.register.has_account')} </span>
                    <Link to="/login" className="font-bold text-emerald-600 hover:text-emerald-500 transition-colors">
                        {t('auth.register.login_link')}
                    </Link>
                </div>
            </form>
        </AuthLayout>
    );
};

export default RegisterPage;
