"use client";

import React from "react";
import { ChevronDown, ChevronUp } from "lucide-react";
import { useTranslation } from "react-i18next";

const FaqItem = ({ question, answer }: { question: string; answer: string }) => {
    const [isOpen, setIsOpen] = React.useState(false);

    return (
        <div className="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900 mb-4 transition-all hover:border-emerald-500/30">
            <button
                onClick={() => setIsOpen(!isOpen)}
                className="w-full px-6 py-4 flex items-center justify-between text-left font-bold text-slate-900 dark:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors"
            >
                <span>{question}</span>
                {isOpen ? <ChevronUp className="text-emerald-500" /> : <ChevronDown className="text-slate-400" />}
            </button>
            {isOpen && (
                <div className="px-6 py-4 bg-slate-50/50 dark:bg-slate-950 border-t border-slate-100 dark:border-slate-800">
                    <p className="text-slate-600 dark:text-slate-400 leading-relaxed">{answer}</p>
                </div>
            )}
        </div>
    );
};

const FaqPage = () => {
    const { t } = useTranslation();

    const faqs = [
        {
            question: t('faq.q1'),
            answer: t('faq.a1')
        },
        {
            question: t('faq.q2'),
            answer: t('faq.a2')
        },
        {
            question: t('faq.q3'),
            answer: t('faq.a3')
        },
        {
            question: t('faq.q4'),
            answer: t('faq.a4')
        },
        {
            question: t('faq.q5'),
            answer: t('faq.a5')
        }
    ];

    return (
        <div className="container mx-auto px-4 py-20 max-w-3xl">
            <h1 className="text-4xl font-bold text-slate-900 dark:text-white mb-4 text-center">
                {t('faq.title')}
            </h1>
            <p className="text-slate-600 dark:text-slate-400 text-center mb-12">
                {t('faq.subtitle')}
            </p>

            <div>
                {faqs.map((faq, index) => (
                    <FaqItem key={index} {...faq} />
                ))}
            </div>
        </div>
    );
};

export default FaqPage;
