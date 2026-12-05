"use client";

import React from "react";
import { useTranslation, Trans } from "react-i18next";
import { useNavigate } from "@/core/routing";
import {
    Sparkles,
    MessageSquare,
    Mic,
    Brain,
    TrendingUp,
    Bell,
    Target,
    Zap,
    ArrowRight,
    CheckCircle2
} from "lucide-react";
import Button from "@/core/ui/Button";
import Card from "@/core/ui/Card";

const AIFeaturesPage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();

    const features = [
        {
            icon: MessageSquare,
            titleKey: 'ai.feat_magic_title',
            descKey: 'ai.feat_magic_desc',
            color: 'emerald',
            demo: '"Ho pagato 45€ di benzina"'
        },
        {
            icon: Mic,
            titleKey: 'ai.feat_voice_title',
            descKey: 'ai.feat_voice_desc',
            color: 'blue',
            demo: '"Metti 200€ nel PAC mensile"'
        },
        {
            icon: Brain,
            titleKey: 'ai.feat_categorize_title',
            descKey: 'ai.feat_categorize_desc',
            color: 'purple',
            demo: 'Netflix → Abbonamenti'
        },
        {
            icon: TrendingUp,
            titleKey: 'ai.feat_predict_title',
            descKey: 'ai.feat_predict_desc',
            color: 'cyan',
            demo: '📉 -15% rispetto al mese scorso'
        },
        {
            icon: Bell,
            titleKey: 'ai.feat_anomaly_title',
            descKey: 'ai.feat_anomaly_desc',
            color: 'amber',
            demo: '⚠️ Bolletta +22% vs media'
        },
        {
            icon: Target,
            titleKey: 'ai.feat_goals_title',
            descKey: 'ai.feat_goals_desc',
            color: 'rose',
            demo: '🎯 Giappone: 340€/mese per 12 mesi'
        }
    ];

    const colorMap: Record<string, string> = {
        emerald: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400',
        blue: 'bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400',
        purple: 'bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400',
        cyan: 'bg-cyan-100 dark:bg-cyan-900/30 text-cyan-600 dark:text-cyan-400',
        amber: 'bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400',
        rose: 'bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400',
    };

    return (
        <div className="container mx-auto px-4 py-20">
            {/* Hero */}
            <div className="text-center max-w-4xl mx-auto mb-20">
                <div className="inline-flex items-center gap-2 bg-gradient-to-r from-emerald-500 to-cyan-500 text-white px-4 py-2 rounded-full text-sm font-bold mb-6">
                    <Sparkles className="w-4 h-4" />
                    {t('ai.badge')}
                </div>
                <h1 className="text-4xl md:text-6xl font-black text-slate-900 dark:text-white mb-6 leading-tight">
                    <Trans i18nKey="ai.hero_title" components={{ gradient: <span className="bg-gradient-to-r from-emerald-500 to-cyan-500 bg-clip-text text-transparent" /> }} />
                </h1>
                <p className="text-xl text-slate-600 dark:text-slate-400 mb-8 max-w-2xl mx-auto">
                    {t('ai.hero_subtitle')}
                </p>

                {/* Demo Card */}
                <Card className="max-w-lg mx-auto p-6 bg-gradient-to-br from-slate-900 to-slate-800 border-slate-700 text-left">
                    <div className="flex items-start gap-4">
                        <div className="bg-emerald-500/20 p-3 rounded-xl">
                            <MessageSquare className="w-6 h-6 text-emerald-400" />
                        </div>
                        <div className="flex-1">
                            <p className="text-slate-400 text-sm mb-2">{t('ai.demo_label')}</p>
                            <p className="text-white text-lg font-medium mb-4">
                                &quot;{t('ai.demo_input')}&quot;
                            </p>
                            <div className="flex items-center gap-2 text-emerald-400 text-sm">
                                <CheckCircle2 className="w-4 h-4" />
                                <span>{t('ai.demo_result')}</span>
                            </div>
                        </div>
                    </div>
                </Card>
            </div>

            {/* Features Grid */}
            <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-6xl mx-auto mb-20">
                {features.map((feat, idx) => {
                    const Icon = feat.icon;
                    return (
                        <Card key={idx} className="p-6 hover:shadow-xl transition-shadow">
                            <div className={`w-12 h-12 rounded-xl ${colorMap[feat.color]} flex items-center justify-center mb-4`}>
                                <Icon className="w-6 h-6" />
                            </div>
                            <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-2">
                                {t(feat.titleKey)}
                            </h3>
                            <p className="text-slate-600 dark:text-slate-400 mb-4">
                                {t(feat.descKey)}
                            </p>
                            <div className="bg-slate-100 dark:bg-slate-800 rounded-lg px-3 py-2 text-sm font-mono text-slate-700 dark:text-slate-300">
                                {feat.demo}
                            </div>
                        </Card>
                    );
                })}
            </div>

            {/* How It Works */}
            <div className="max-w-4xl mx-auto mb-20">
                <h2 className="text-3xl font-bold text-slate-900 dark:text-white text-center mb-12">
                    {t('ai.how_title')}
                </h2>
                <div className="grid md:grid-cols-3 gap-8">
                    {[1, 2, 3].map((step) => (
                        <div key={step} className="text-center">
                            <div className="w-12 h-12 bg-emerald-500 text-white rounded-full flex items-center justify-center text-xl font-bold mx-auto mb-4">
                                {step}
                            </div>
                            <h3 className="font-bold text-slate-900 dark:text-white mb-2">
                                {t(`ai.step_${step}_title`)}
                            </h3>
                            <p className="text-slate-600 dark:text-slate-400">
                                {t(`ai.step_${step}_desc`)}
                            </p>
                        </div>
                    ))}
                </div>
            </div>

            {/* CTA */}
            <div className="text-center bg-gradient-to-r from-emerald-500 to-cyan-500 rounded-3xl p-12 max-w-4xl mx-auto">
                <h2 className="text-3xl font-bold text-white mb-4">
                    {t('ai.cta_title')}
                </h2>
                <p className="text-white/80 mb-8 max-w-lg mx-auto">
                    {t('ai.cta_desc')}
                </p>
                <Button
                    variant="secondary"
                    size="lg"
                    onClick={() => navigate('/pricing')}
                    className="bg-white text-emerald-600 hover:bg-white/90 border-0"
                >
                    {t('ai.cta_button')} <ArrowRight className="w-5 h-5 ml-2" />
                </Button>
            </div>
        </div>
    );
};

export default AIFeaturesPage;
