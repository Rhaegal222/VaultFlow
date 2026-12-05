"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { useNavigate } from "@/core/routing";
import {
    Check,
    X,
    Sparkles,
    Shield,
    Zap,
    Crown,
    Cloud,
    MessageSquare,
    Brain,
    TrendingUp,
    Bell,
    Headphones,
    Mic
} from "lucide-react";
import Button from "@/core/ui/Button";
import Card from "@/core/ui/Card";

const PricingPage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();

    const plans = [
        {
            key: 'free',
            icon: Shield,
            iconBg: 'bg-slate-100 dark:bg-slate-800',
            iconColor: 'text-slate-600 dark:text-slate-400',
            price: '€0',
            priceLabel: 'forever',
            popular: false,
            features: ['local', 'encryption', 'export', 'categories', 'offline'],
            color: 'slate'
        },
        {
            key: 'pro',
            icon: Cloud,
            iconBg: 'bg-blue-100 dark:bg-blue-900/30',
            iconColor: 'text-blue-600 dark:text-blue-400',
            price: '€5.99',
            priceLabel: 'per_month',
            popular: false,
            features: ['cloud', 'multidevice', 'backup', 'priority_email'],
            includesFree: true,
            color: 'blue'
        },
        {
            key: 'plus',
            icon: Sparkles,
            iconBg: 'bg-gradient-to-br from-emerald-500 to-cyan-500',
            iconColor: 'text-white',
            price: '€9.99',
            priceLabel: 'per_month',
            popular: true,
            features: ['magic', 'voice', 'categorize', 'predict', 'anomaly', 'goals', 'support_ai'],
            includesPro: true,
            color: 'emerald'
        }
    ];

    const comparisonFeatures = [
        { key: 'tracking', free: 'manual', pro: 'manual', plus: 'ai' },
        { key: 'categories', free: true, pro: true, plus: 'ai_auto' },
        { key: 'reports', free: 'basic', pro: 'advanced', plus: 'predictive' },
        { key: 'cloud_sync', free: false, pro: true, plus: true },
        { key: 'voice_input', free: false, pro: false, plus: true },
        { key: 'anomaly_detection', free: false, pro: false, plus: true },
        { key: 'smart_goals', free: false, pro: false, plus: true },
        { key: 'support', free: 'email', pro: 'email_priority', plus: 'ai_chat' },
        { key: 'encryption', free: true, pro: true, plus: true },
        { key: 'offline', free: true, pro: true, plus: true },
    ];

    return (
        <div className="container mx-auto px-4 py-20">
            {/* Header */}
            <div className="text-center max-w-3xl mx-auto mb-16">
                <h1 className="text-4xl md:text-5xl font-black text-slate-900 dark:text-white mb-4">
                    {t('pricing.title')}
                </h1>
                <p className="text-xl text-slate-600 dark:text-slate-400">
                    {t('pricing.subtitle')}
                </p>
            </div>

            {/* 3 Pricing Cards */}
            <div className="grid md:grid-cols-3 gap-6 max-w-6xl mx-auto mb-20">
                {plans.map((plan) => {
                    const Icon = plan.icon;
                    const isPopular = plan.popular;

                    return (
                        <Card
                            key={plan.key}
                            className={`p-6 relative flex flex-col ${isPopular ? 'border-2 border-emerald-500 shadow-xl shadow-emerald-500/10 scale-105 z-10' : ''}`}
                        >
                            {isPopular && (
                                <div className="absolute -top-4 left-1/2 -translate-x-1/2 bg-gradient-to-r from-emerald-500 to-cyan-500 text-white text-xs font-bold px-4 py-1.5 rounded-full flex items-center gap-1.5">
                                    <Crown className="w-3 h-3" />
                                    {t('pricing.recommended')}
                                </div>
                            )}

                            <div className="flex items-center gap-3 mb-4 mt-2">
                                <div className={`w-10 h-10 ${plan.iconBg} rounded-xl flex items-center justify-center`}>
                                    <Icon className={`w-5 h-5 ${plan.iconColor}`} />
                                </div>
                                <div>
                                    <h2 className="text-xl font-bold text-slate-900 dark:text-white">
                                        {t(`pricing.${plan.key}_name`)}
                                    </h2>
                                    <p className={`text-sm ${isPopular ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-slate-500'}`}>
                                        {t(`pricing.${plan.key}_tagline`)}
                                    </p>
                                </div>
                            </div>

                            <div className="mb-4">
                                <span className="text-4xl font-black text-slate-900 dark:text-white">{plan.price}</span>
                                <span className="text-slate-500 ml-1 text-sm">{t(`pricing.${plan.priceLabel}`)}</span>
                            </div>

                            <p className="text-slate-600 dark:text-slate-400 text-sm mb-6">
                                {t(`pricing.${plan.key}_desc`)}
                            </p>

                            {(plan.includesFree || plan.includesPro) && (
                                <p className="text-xs text-slate-500 mb-3 flex items-center gap-1">
                                    <Check className="w-3 h-3 text-emerald-500" />
                                    {t(`pricing.includes_${plan.includesPro ? 'pro' : 'free'}`)}
                                </p>
                            )}

                            <ul className="space-y-2 mb-6 flex-1">
                                {plan.features.map((feat) => (
                                    <li key={feat} className="flex items-start gap-2 text-sm">
                                        <Check className={`w-4 h-4 shrink-0 mt-0.5 ${isPopular ? 'text-emerald-500' : 'text-blue-500'}`} />
                                        <span className="text-slate-700 dark:text-slate-300">
                                            {t(`pricing.feat_${feat}`)}
                                        </span>
                                    </li>
                                ))}
                            </ul>

                            <Button
                                fullWidth
                                color={isPopular ? 'emerald' : plan.key === 'pro' ? 'blue' : 'slate'}
                                variant={isPopular ? 'primary' : 'secondary'}
                                onClick={() => navigate('/app')}
                            >
                                {t(`pricing.${plan.key}_cta`)}
                                {isPopular && <Zap className="w-4 h-4 ml-1" />}
                            </Button>
                        </Card>
                    );
                })}
            </div>

            {/* Comparison Table */}
            <div className="max-w-5xl mx-auto">
                <h3 className="text-2xl font-bold text-slate-900 dark:text-white text-center mb-8">
                    {t('pricing.compare_title')}
                </h3>
                <Card className="overflow-hidden overflow-x-auto">
                    <table className="w-full min-w-[600px]">
                        <thead>
                            <tr className="border-b border-slate-200 dark:border-slate-800">
                                <th className="text-left p-4 text-slate-600 dark:text-slate-400 font-medium">{t('pricing.feature')}</th>
                                <th className="p-4 text-center text-slate-600 dark:text-slate-400 font-medium">Free</th>
                                <th className="p-4 text-center text-blue-600 dark:text-blue-400 font-medium">Pro</th>
                                <th className="p-4 text-center bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 font-bold">Plus AI</th>
                            </tr>
                        </thead>
                        <tbody>
                            {comparisonFeatures.map((feat, idx) => (
                                <tr key={feat.key} className={idx % 2 === 0 ? 'bg-slate-50 dark:bg-slate-900/50' : ''}>
                                    <td className="p-4 text-slate-700 dark:text-slate-300">{t(`pricing.compare_${feat.key}`)}</td>
                                    {['free', 'pro', 'plus'].map((plan) => {
                                        const value = feat[plan as keyof typeof feat];
                                        const isPlusCol = plan === 'plus';
                                        return (
                                            <td key={plan} className={`p-4 text-center ${isPlusCol ? 'bg-emerald-50/50 dark:bg-emerald-900/10' : ''}`}>
                                                {value === true ? (
                                                    <Check className={`w-5 h-5 mx-auto ${isPlusCol ? 'text-emerald-500' : 'text-blue-500'}`} />
                                                ) : value === false ? (
                                                    <X className="w-5 h-5 text-slate-300 dark:text-slate-600 mx-auto" />
                                                ) : (
                                                    <span className={isPlusCol ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-slate-600 dark:text-slate-400'}>
                                                        {t(`pricing.val_${value}`)}
                                                    </span>
                                                )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Card>
            </div>

            {/* Trust Badge */}
            <div className="mt-16 text-center">
                <div className="inline-flex items-center gap-3 bg-slate-100 dark:bg-slate-800 px-6 py-3 rounded-full">
                    <Shield className="w-5 h-5 text-emerald-500" />
                    <span className="text-slate-700 dark:text-slate-300 text-sm">
                        {t('pricing.trust_badge')}
                    </span>
                </div>
            </div>
        </div>
    );
};

export default PricingPage;
