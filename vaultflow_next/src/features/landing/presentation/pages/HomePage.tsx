"use client";

import React, { useState, useEffect } from "react";
import { useTranslation, Trans } from "react-i18next";
import { useNavigate } from "@/core/routing";
import {
    Sparkles,
    MessageSquare,
    Shield,
    Zap,
    ArrowRight,
    CheckCircle2,
    XCircle,
    Brain,
    TrendingUp,
    Clock
} from "lucide-react";
import Button from "@/core/ui/Button";
import Card from "@/core/ui/Card";
import { VaultFlowIcon } from "@/components/icons/BrandIcons";

const HomePage = () => {
    const { t } = useTranslation();
    const navigate = useNavigate();

    const comparisonItems = [
        { key: 'manual_entry', manual: true, ai: false },
        { key: 'categorization', manual: true, ai: false },
        { key: 'time_spent', manual: '15 min/giorno', ai: '10 secondi' },
        { key: 'errors', manual: true, ai: false },
    ];

    const benefits = [
        { icon: Clock, titleKey: 'home.ben_time_title', descKey: 'home.ben_time_desc' },
        { icon: Brain, titleKey: 'home.ben_smart_title', descKey: 'home.ben_smart_desc' },
        { icon: Shield, titleKey: 'home.ben_privacy_title', descKey: 'home.ben_privacy_desc' },
    ];

    // Animation Sequencer State
    const [step, setStep] = useState<'USER_TYPING' | 'USER_SENT' | 'AI_THINKING' | 'AI_TYPING' | 'COMPLETED'>('USER_TYPING');
    const [typedUserText, setTypedUserText] = useState("");
    const [typedAIText, setTypedAIText] = useState("");
    const [isAITypingDone, setIsAITypingDone] = useState(false);

    const userText = t('home.demo_input');
    const aiTextRaw = t('home.demo_result');
    const cleanAIText = aiTextRaw.replace(/<[^>]*>/g, '');

    useEffect(() => {
        if (step === 'USER_TYPING') {
            if (typedUserText.length < userText.length) {
                const timeout = setTimeout(() => {
                    setTypedUserText(userText.slice(0, typedUserText.length + 1));
                }, 50);
                return () => clearTimeout(timeout);
            } else {
                setTimeout(() => setStep('USER_SENT'), 500);
            }
        }

        if (step === 'USER_SENT') {
            setTimeout(() => setStep('AI_THINKING'), 800);
        }

        if (step === 'AI_THINKING') {
            setTimeout(() => setStep('AI_TYPING'), 2000);
        }

        if (step === 'AI_TYPING') {
            if (typedAIText.length < cleanAIText.length) {
                const timeout = setTimeout(() => {
                    setTypedAIText(cleanAIText.slice(0, typedAIText.length + 1));
                }, 30);
                return () => clearTimeout(timeout);
            } else {
                setTimeout(() => setStep('COMPLETED'), 1000);
            }
        }
    }, [step, typedUserText, typedAIText, userText, cleanAIText]);

    return (
        <div className="overflow-hidden">
            {/* Hero Section */}
            <section className="container mx-auto px-4 pt-32 pb-20 md:pb-32 relative">
                <div className="absolute -inset-x-[100vw] inset-y-0 bg-gradient-to-br from-emerald-500/10 via-transparent to-cyan-500/10 pointer-events-none" />

                <div className="max-w-5xl mx-auto text-center relative">
                    <div className="inline-flex items-center gap-2 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 px-4 py-2 rounded-full text-sm font-medium mb-8">
                        <Sparkles className="w-4 h-4" />
                        {t('home.badge')}
                    </div>

                    <h1 className="text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-black text-slate-900 dark:text-white mb-6 leading-tight">
                        <Trans
                            i18nKey="home.hero_title"
                            components={{
                                gradient: <span className="bg-gradient-to-r from-emerald-500 to-cyan-500 bg-clip-text text-transparent" />,
                                br: <br />
                            }}
                        />
                    </h1>

                    <p className="text-xl md:text-2xl text-slate-600 dark:text-slate-400 mb-10 max-w-3xl mx-auto">
                        {t('home.hero_subtitle')}
                    </p>

                    <div className="flex flex-col sm:flex-row gap-4 justify-center px-4">
                        <Button
                            size="lg"
                            color="emerald"
                            onClick={() => navigate('/app')}
                        >
                            {t('home.cta_start')} <ArrowRight className="w-5 h-5 ml-2" />
                        </Button>
                        <Button
                            size="lg"
                            variant="secondary"
                            onClick={() => navigate('/features')}
                        >
                            {t('home.cta_features')}
                        </Button>
                    </div>

                    {/* Demo Preview - Chat UI */}
                    <div className="mt-20 max-w-2xl mx-auto space-y-8 text-left h-[320px]">
                        {/* Status / Input Bar (only visible at start) */}
                        {step === 'USER_TYPING' && (
                            <div className="flex justify-center mb-8">
                                <div className="bg-white/5 dark:bg-slate-800/50 border border-slate-200/50 dark:border-slate-700/50 rounded-2xl p-4 w-full animate-in fade-in zoom-in-95 duration-500">
                                    <p className="text-slate-500 dark:text-slate-400 font-mono text-sm flex items-center gap-2">
                                        <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                                        {typedUserText}
                                        <span className="w-1.5 h-5 bg-emerald-500 animate-[pulse_0.8s_infinite] ml-1" />
                                    </p>
                                </div>
                            </div>
                        )}

                        {/* User Message */}
                        {(step === 'USER_SENT' || step === 'AI_THINKING' || step === 'AI_TYPING' || step === 'COMPLETED') && (
                            <div className="flex justify-end gap-3 animate-in fade-in slide-in-from-right-4 duration-500">
                                <div className="bg-white dark:bg-slate-800 p-4 px-6 rounded-3xl rounded-tr-none shadow-lg shadow-slate-200/50 dark:shadow-none border border-slate-200 dark:border-slate-700 max-w-[80%]">
                                    <p className="text-slate-800 dark:text-slate-200 font-medium">
                                        &quot;{userText}&quot;
                                    </p>
                                </div>
                            </div>
                        )}

                        {/* AI Response Bubble */}
                        {(step === 'AI_THINKING' || step === 'AI_TYPING' || step === 'COMPLETED') && (
                            <div className="flex justify-start gap-4 animate-in fade-in slide-in-from-left-4 duration-700">
                                <div className="w-12 h-12 rounded-full bg-emerald-500/10 flex items-center justify-center shrink-0 border border-emerald-500/30 shadow-inner">
                                    <VaultFlowIcon className="w-7 h-7" />
                                </div>
                                <div className="space-y-3 max-w-[85%]">
                                    {step === 'AI_THINKING' ? (
                                        <div className="bg-emerald-500/[0.03] dark:bg-emerald-500/10 p-4 px-6 rounded-3xl rounded-tl-none border border-emerald-500/20 backdrop-blur-md">
                                            <div className="flex gap-1.5 py-2">
                                                <div className="w-2 h-2 rounded-full bg-emerald-500/40 animate-bounce [animation-delay:-0.3s]" />
                                                <div className="w-2 h-2 rounded-full bg-emerald-500/40 animate-bounce [animation-delay:-0.15s]" />
                                                <div className="w-2 h-2 rounded-full bg-emerald-500/40 animate-bounce" />
                                            </div>
                                        </div>
                                    ) : (
                                        <>
                                            <div className="bg-emerald-500/[0.03] dark:bg-emerald-500/10 p-6 rounded-3xl rounded-tl-none border border-emerald-500/20 backdrop-blur-md shadow-xl shadow-emerald-500/5 animate-in fade-in slide-in-from-bottom-2 duration-500">
                                                <p className="text-slate-800 dark:text-slate-200 leading-relaxed text-lg">
                                                    {step === 'AI_TYPING' ? (
                                                        <span>{typedAIText}</span>
                                                    ) : (
                                                        <Trans
                                                            i18nKey="home.demo_result"
                                                            components={{
                                                                bold: (
                                                                    <span className="font-bold bg-gradient-to-r from-emerald-600 to-cyan-600 dark:from-emerald-400 dark:to-cyan-400 bg-clip-text text-transparent drop-shadow-[0_0_8px_rgba(16,185,129,0.3)] animate-in fade-in duration-1000" />
                                                                )
                                                            }}
                                                        />
                                                    )}
                                                </p>
                                            </div>
                                            {step === 'COMPLETED' && (
                                                <div className="flex items-center gap-2 pl-2 animate-in fade-in zoom-in-95 duration-300">
                                                    <span className="text-[10px] uppercase tracking-[0.2em] font-black text-slate-400 dark:text-slate-500 flex items-center gap-1.5">
                                                        <span className="w-1.5 h-1.5 rounded-full bg-emerald-500" />
                                                        {t('home.demo_status')}
                                                    </span>
                                                </div>
                                            )}
                                        </>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </section>

            {/* Goodbye Excel Section */}
            <section className="bg-slate-100 dark:bg-slate-900/50 py-24">
                <div className="container mx-auto px-4">
                    <div className="text-center mb-16">
                        <h2 className="text-3xl md:text-4xl font-bold text-slate-900 dark:text-white mb-4">
                            {t('home.excel_title')}
                        </h2>
                        <p className="text-slate-600 dark:text-slate-400 text-lg max-w-2xl mx-auto">
                            {t('home.excel_subtitle')}
                        </p>
                    </div>

                    <div className="max-w-4xl mx-auto">
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
                            {/* Manual Column */}
                            <Card className="p-8 border-red-200 dark:border-red-900/50">
                                <div className="flex items-center gap-3 mb-6">
                                    <XCircle className="w-8 h-8 text-red-500" />
                                    <h3 className="text-xl font-bold text-slate-900 dark:text-white">
                                        {t('home.excel_manual')}
                                    </h3>
                                </div>
                                <ul className="space-y-4">
                                    {['entry', 'categorize', 'time', 'errors'].map((item) => (
                                        <li key={item} className="flex items-start gap-3 text-slate-600 dark:text-slate-400">
                                            <XCircle className="w-5 h-5 text-red-400 shrink-0 mt-0.5" />
                                            <span>{t(`home.manual_${item}`)}</span>
                                        </li>
                                    ))}
                                </ul>
                            </Card>

                            {/* AI Column */}
                            <Card className="p-8 border-emerald-200 dark:border-emerald-900/50 bg-gradient-to-br from-emerald-50 to-cyan-50 dark:from-emerald-900/20 dark:to-cyan-900/20">
                                <div className="flex items-center gap-3 mb-6">
                                    <Sparkles className="w-8 h-8 text-emerald-500" />
                                    <h3 className="text-xl font-bold text-slate-900 dark:text-white">
                                        {t('home.excel_ai')}
                                    </h3>
                                </div>
                                <ul className="space-y-4">
                                    {['entry', 'categorize', 'time', 'errors'].map((item) => (
                                        <li key={item} className="flex items-start gap-3 text-slate-700 dark:text-slate-300">
                                            <CheckCircle2 className="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" />
                                            <span>{t(`home.ai_${item}`)}</span>
                                        </li>
                                    ))}
                                </ul>
                            </Card>
                        </div>
                    </div>
                </div>
            </section>

            {/* How It Works */}
            <section className="py-24">
                <div className="container mx-auto px-4">
                    <div className="text-center mb-16">
                        <h2 className="text-3xl md:text-4xl font-bold text-slate-900 dark:text-white mb-4">
                            {t('home.how_title')}
                        </h2>
                        <p className="text-slate-600 dark:text-slate-400 text-lg">
                            {t('home.how_subtitle')}
                        </p>
                    </div>

                    <div className="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        {[1, 2, 3].map((step) => (
                            <div key={step} className="text-center">
                                <div className="w-16 h-16 bg-gradient-to-br from-emerald-500 to-cyan-500 text-white rounded-2xl flex items-center justify-center text-2xl font-bold mx-auto mb-6 shadow-lg shadow-emerald-500/30">
                                    {step}
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">
                                    {t(`home.step_${step}_title`)}
                                </h3>
                                <p className="text-slate-600 dark:text-slate-400">
                                    {t(`home.step_${step}_desc`)}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* Benefits */}
            <section className="bg-slate-100 dark:bg-slate-900/50 py-24">
                <div className="container mx-auto px-4">
                    <div className="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        {benefits.map((benefit, idx) => {
                            const Icon = benefit.icon;
                            return (
                                <Card key={idx} className="p-8 text-center">
                                    <div className="w-14 h-14 bg-emerald-100 dark:bg-emerald-900/30 rounded-xl flex items-center justify-center mx-auto mb-6">
                                        <Icon className="w-7 h-7 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">
                                        {t(benefit.titleKey)}
                                    </h3>
                                    <p className="text-slate-600 dark:text-slate-400">
                                        {t(benefit.descKey)}
                                    </p>
                                </Card>
                            );
                        })}
                    </div>
                </div>
            </section>

            {/* Final CTA */}
            <section className="py-24">
                <div className="container mx-auto px-4">
                    <div className="relative max-w-5xl mx-auto rounded-3xl overflow-hidden p-12 md:p-24 text-center group">
                        {/* Interactive Background */}
                        <div className="absolute inset-0 bg-gradient-to-br from-emerald-600 to-cyan-700 transition-colors duration-500" />

                        {/* Decorative Glows */}
                        <div className="absolute top-0 right-0 w-[500px] h-[500px] bg-emerald-400/30 rounded-full blur-[100px] -translate-y-1/2 translate-x-1/3 mix-blend-overlay" />
                        <div className="absolute bottom-0 left-0 w-[500px] h-[500px] bg-cyan-400/30 rounded-full blur-[100px] translate-y-1/3 -translate-x-1/3 mix-blend-overlay" />

                        {/* Content */}
                        <div className="relative z-10 flex flex-col items-center justify-center space-y-8">
                            <h2 className="text-4xl md:text-5xl font-bold text-white tracking-tight drop-shadow-sm">
                                {t('home.final_cta_title')}
                            </h2>
                            <p className="text-emerald-50/90 text-lg md:text-xl max-w-2xl mx-auto leading-relaxed font-medium">
                                {t('home.final_cta_desc')}
                            </p>

                            <div className="pt-4 flex flex-col sm:flex-row gap-4 items-center">
                                <Button
                                    size="lg"
                                    onClick={() => navigate('/app')}
                                    className="!bg-white !text-emerald-950 hover:bg-emerald-50 border-0 shadow-xl shadow-emerald-900/20 font-bold px-8 h-12 text-base transition-all hover:scale-105 active:scale-95"
                                >
                                    {t('home.final_cta_button')}
                                    <Zap className="w-5 h-5 ml-2 fill-current" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    );
};

export default HomePage;
