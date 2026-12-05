"use client";

import React from 'react';
import {
    AreaChart,
    Area,
    XAxis,
    YAxis,
    CartesianGrid,
    Tooltip,
    ResponsiveContainer,
} from 'recharts';

interface TrendDataPoint {
    month: string;
    income: number;
    expenses: number;
}

interface TrendLineChartProps {
    data: TrendDataPoint[];
    className?: string;
}

/**
 * Trend Line Chart - Income vs Expenses over time
 */
export const TrendLineChart: React.FC<TrendLineChartProps> = ({
    data,
    className = '',
}) => {
    if (!data || data.length === 0) {
        return (
            <div className={`flex items-center justify-center h-64 text-slate-400 ${className}`}>
                Nessun dato disponibile
            </div>
        );
    }

    const CustomTooltip = ({ active, payload, label }: any) => {
        if (active && payload && payload.length) {
            return (
                <div className="bg-white dark:bg-slate-800 px-4 py-3 rounded-lg shadow-lg border border-slate-200 dark:border-slate-700">
                    <p className="font-medium text-slate-800 dark:text-slate-200 mb-2">{label}</p>
                    {payload.map((entry: any, index: number) => (
                        <p key={index} className="text-sm" style={{ color: entry.color }}>
                            {entry.name}: €{entry.value.toLocaleString('it-IT', { minimumFractionDigits: 2 })}
                        </p>
                    ))}
                </div>
            );
        }
        return null;
    };

    return (
        <div className={`h-64 ${className}`}>
            <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={data} margin={{ top: 10, right: 10, left: 0, bottom: 0 }}>
                    <defs>
                        <linearGradient id="incomeGradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="5%" stopColor="#10b981" stopOpacity={0.3} />
                            <stop offset="95%" stopColor="#10b981" stopOpacity={0} />
                        </linearGradient>
                        <linearGradient id="expensesGradient" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="5%" stopColor="#ef4444" stopOpacity={0.3} />
                            <stop offset="95%" stopColor="#ef4444" stopOpacity={0} />
                        </linearGradient>
                    </defs>
                    <CartesianGrid strokeDasharray="3 3" className="stroke-slate-200 dark:stroke-slate-700" />
                    <XAxis
                        dataKey="month"
                        axisLine={false}
                        tickLine={false}
                        className="text-xs fill-slate-500"
                    />
                    <YAxis
                        axisLine={false}
                        tickLine={false}
                        className="text-xs fill-slate-500"
                        tickFormatter={(value) => `€${value}`}
                    />
                    <Tooltip content={<CustomTooltip />} />
                    <Area
                        type="monotone"
                        dataKey="income"
                        name="Entrate"
                        stroke="#10b981"
                        strokeWidth={2}
                        fill="url(#incomeGradient)"
                    />
                    <Area
                        type="monotone"
                        dataKey="expenses"
                        name="Uscite"
                        stroke="#ef4444"
                        strokeWidth={2}
                        fill="url(#expensesGradient)"
                    />
                </AreaChart>
            </ResponsiveContainer>
        </div>
    );
};

export default TrendLineChart;
