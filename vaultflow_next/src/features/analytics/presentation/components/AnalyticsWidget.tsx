"use client";

import React, { useState } from 'react';
import { TrendingUp, PieChart as PieChartIcon } from 'lucide-react';
import Card from '@/core/ui/Card';
import { ExpensesPieChart } from '@/components/charts/ExpensesPieChart';
import { TrendLineChart } from '@/components/charts/TrendLineChart';

// Mock data - will be replaced with real data from API
const MOCK_EXPENSES_DATA = [
    { name: 'Trasporti', value: 245.50, color: '#3b82f6' },
    { name: 'Alimentari', value: 523.80, color: '#10b981' },
    { name: 'Intrattenimento', value: 89.99, color: '#f59e0b' },
    { name: 'Bollette', value: 198.00, color: '#8b5cf6' },
    { name: 'Salute', value: 45.00, color: '#ef4444' },
    { name: 'Altro', value: 156.30, color: '#64748b' },
];

const MOCK_TREND_DATA = [
    { month: 'Gen', income: 2500, expenses: 1850 },
    { month: 'Feb', income: 2500, expenses: 2100 },
    { month: 'Mar', income: 2800, expenses: 1950 },
    { month: 'Apr', income: 2500, expenses: 2200 },
    { month: 'Mag', income: 3000, expenses: 1800 },
    { month: 'Giu', income: 2500, expenses: 2050 },
];

type ChartView = 'pie' | 'trend';

/**
 * Analytics Widget - Financial charts visualization
 */
const AnalyticsWidget: React.FC = () => {
    const [activeView, setActiveView] = useState<ChartView>('trend');

    return (
        <Card className="col-span-2 row-span-2">
            <div className="p-4 h-full flex flex-col">
                {/* Header */}
                <div className="flex items-center justify-between mb-4">
                    <h3 className="text-lg font-semibold text-slate-800 dark:text-slate-200">
                        Analisi Finanziaria
                    </h3>
                    <div className="flex gap-1 bg-slate-100 dark:bg-slate-700 p-1 rounded-lg">
                        <button
                            onClick={() => setActiveView('trend')}
                            className={`px-3 py-1.5 rounded-md text-sm font-medium transition-all flex items-center gap-1.5
                                ${activeView === 'trend'
                                    ? 'bg-white dark:bg-slate-600 text-emerald-600 dark:text-emerald-400 shadow-sm'
                                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                                }`}
                        >
                            <TrendingUp className="w-4 h-4" />
                            Trend
                        </button>
                        <button
                            onClick={() => setActiveView('pie')}
                            className={`px-3 py-1.5 rounded-md text-sm font-medium transition-all flex items-center gap-1.5
                                ${activeView === 'pie'
                                    ? 'bg-white dark:bg-slate-600 text-emerald-600 dark:text-emerald-400 shadow-sm'
                                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                                }`}
                        >
                            <PieChartIcon className="w-4 h-4" />
                            Categorie
                        </button>
                    </div>
                </div>

                {/* Chart Container */}
                <div className="flex-1 min-h-0">
                    {activeView === 'trend' ? (
                        <TrendLineChart data={MOCK_TREND_DATA} />
                    ) : (
                        <ExpensesPieChart data={MOCK_EXPENSES_DATA} />
                    )}
                </div>

                {/* Summary Footer */}
                <div className="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700">
                    <div className="grid grid-cols-3 gap-4 text-center">
                        <div>
                            <p className="text-xs text-slate-500 dark:text-slate-400">Entrate (mese)</p>
                            <p className="text-lg font-bold text-emerald-600 dark:text-emerald-400">
                                €2.500
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 dark:text-slate-400">Uscite (mese)</p>
                            <p className="text-lg font-bold text-red-500 dark:text-red-400">
                                €1.258
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 dark:text-slate-400">Risparmio</p>
                            <p className="text-lg font-bold text-slate-800 dark:text-slate-200">
                                €1.242
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </Card>
    );
};

export default AnalyticsWidget;
