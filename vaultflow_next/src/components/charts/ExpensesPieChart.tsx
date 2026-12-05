"use client";

import React from 'react';
import {
    PieChart,
    Pie,
    Cell,
    ResponsiveContainer,
    Legend,
    Tooltip,
} from 'recharts';

interface ExpenseCategory {
    name: string;
    value: number;
    color: string;
    [key: string]: string | number;
}

interface ExpensesPieChartProps {
    data: ExpenseCategory[];
    className?: string;
}

/**
 * Expenses Pie Chart - Category breakdown visualization
 */
export const ExpensesPieChart: React.FC<ExpensesPieChartProps> = ({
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

    const total = data.reduce((sum, item) => sum + item.value, 0);

    const CustomTooltip = ({ active, payload }: any) => {
        if (active && payload && payload.length) {
            const item = payload[0].payload;
            const percentage = ((item.value / total) * 100).toFixed(1);
            return (
                <div className="bg-white dark:bg-slate-800 px-4 py-2 rounded-lg shadow-lg border border-slate-200 dark:border-slate-700">
                    <p className="font-medium text-slate-800 dark:text-slate-200">{item.name}</p>
                    <p className="text-sm text-slate-600 dark:text-slate-400">
                        €{item.value.toLocaleString('it-IT', { minimumFractionDigits: 2 })}
                    </p>
                    <p className="text-xs text-slate-500">{percentage}%</p>
                </div>
            );
        }
        return null;
    };

    return (
        <div className={`h-64 ${className}`}>
            <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                    <Pie
                        data={data}
                        cx="50%"
                        cy="50%"
                        innerRadius={50}
                        outerRadius={80}
                        paddingAngle={2}
                        dataKey="value"
                    >
                        {data.map((entry, index) => (
                            <Cell key={`cell-${index}`} fill={entry.color} />
                        ))}
                    </Pie>
                    <Tooltip content={<CustomTooltip />} />
                    <Legend
                        layout="horizontal"
                        verticalAlign="bottom"
                        align="center"
                        formatter={(value) => (
                            <span className="text-sm text-slate-600 dark:text-slate-400">{value}</span>
                        )}
                    />
                </PieChart>
            </ResponsiveContainer>
        </div>
    );
};

export default ExpensesPieChart;
