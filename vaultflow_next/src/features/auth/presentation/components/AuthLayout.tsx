"use client";

import React from 'react';
import { Link } from "@/core/routing";
import { VaultFlowLogo } from '@/components/icons/BrandIcons';
import ThemeToggle from '@/components/ThemeToggle';
import { Home } from 'lucide-react';

interface AuthLayoutProps {
    children: React.ReactNode;
    title: string;
    subtitle: string;
}

const AuthLayout: React.FC<AuthLayoutProps> = ({ children, title, subtitle }) => {
    return (
        <div className="min-h-screen bg-slate-50 dark:bg-slate-950 flex flex-col relative transition-colors duration-300">
            {/* Navbar Minimal */}
            <div className="absolute top-0 left-0 right-0 p-6 flex justify-between items-center z-10">
                <Link to="/" className="hover:opacity-80 transition-opacity">
                    <VaultFlowLogo size={28} />
                </Link>

                <div className="flex items-center gap-2">
                    {/* ThemeToggle might need wrapper or direct usage */}
                    {/* Assuming ThemeToggle is default export from components/ThemeToggle */}
                </div>
            </div>

            <div className="flex-1 flex items-center justify-center p-4">
                <div className="w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden animate-in fade-in zoom-in-95 duration-500">
                    {/* Header */}
                    <div className="p-8 pb-0 text-center">
                        <h2 className="text-2xl font-bold text-slate-900 dark:text-white mb-2">{title}</h2>
                        <p className="text-slate-500 dark:text-slate-400 text-sm whitespace-pre-line">{subtitle}</p>
                    </div>

                    {/* Content */}
                    <div className="p-8 pt-6">
                        {children}
                    </div>
                </div>
            </div>

            {/* Background Decor */}
            <div className="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none z-0">
                <div className="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-emerald-500/10 rounded-full blur-[100px]" />
                <div className="absolute bottom-[-10%] left-[-5%] w-[500px] h-[500px] bg-cyan-500/10 rounded-full blur-[100px]" />
            </div>
        </div>
    );
};

export default AuthLayout;
