"use client";

import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from "@/core/routing";
import { Shield, ArrowRight, Loader2 } from 'lucide-react';
import { Button, Input, Card, FeatureHeader } from '@/core/ui';
import { useAuth } from '../../application/useAuth';

const TwoFactorPage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();
    const { verify2FA, error: authError, isLoading } = useAuth();
    const [code, setCode] = useState('');

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (code.length !== 6) return;

        const success = await verify2FA(code);
        if (success) {
            navigate('/app');
        }
    };

    return (
        <div className="min-h-screen bg-slate-50 dark:bg-slate-900 flex items-center justify-center p-4">
            <Card className="w-full max-w-md p-8">
                <div className="text-center mb-8">
                    <FeatureHeader
                        icon={<Shield className="w-6 h-6" />}
                        title={t('auth.verify_2fa.title')}
                        subtitle={t('auth.verify_2fa.subtitle')}
                        color="emerald"
                        className="justify-center"
                    />
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div>
                        <Input
                            placeholder={t('auth.verify_2fa.code_placeholder')}
                            value={code}
                            onChange={(e) => setCode(e.target.value.replace(/[^0-9]/g, '').slice(0, 6))}
                            className="text-center text-2xl tracking-widest font-mono"
                            maxLength={6}
                        />
                        {authError && (
                            <p className="mt-2 text-sm text-red-500 text-center">
                                {authError}
                            </p>
                        )}
                    </div>

                    <Button
                        fullWidth
                        size="lg"
                        disabled={code.length !== 6 || isLoading}
                        type="submit"
                        className="bg-emerald-600 hover:bg-emerald-700 text-white"
                    >
                        {isLoading ? <Loader2 className="animate-spin" /> : t('auth.verify_2fa.submit_btn')}
                    </Button>

                    <p className="text-center text-sm text-slate-500 dark:text-slate-400">
                        {t('auth.verify_2fa.resend_text')} <button type="button" className="text-emerald-600 hover:underline">{t('auth.verify_2fa.resend_btn')}</button>
                    </p>
                </form>
            </Card>
        </div>
    );
};

export default TwoFactorPage;
