"use client";

import React from "react";
import { Link, useLocation, useNavigate } from "@/core/routing";
import { useTranslation } from "react-i18next";
import ThemeToggle from "@/components/ThemeToggle";
import LanguageToggle from "@/components/LanguageToggle";
import { VaultFlowIcon } from "@/components/icons/BrandIcons";
import { AppFooter } from "@/core/ui";
import Button from "@/core/ui/Button";
import { Menu, X, LogIn, Settings } from "lucide-react";
import OffCanvas from "@/core/ui/OffCanvas";
import Dropdown from "@/core/ui/Dropdown";

export const LandingLayout = ({ children }: { children?: React.ReactNode }) => {
    const { t } = useTranslation();
    const navigate = useNavigate();
    const [isMenuOpen, setIsMenuOpen] = React.useState(false);
    const location = useLocation();

    // Close menu on route change
    React.useEffect(() => {
        setIsMenuOpen(false);
    }, [location.pathname]);

    const navLinks = [
        { name: t('landing.nav_home'), path: "/" },
        { name: t('landing.nav_about'), path: "/about" },
        { name: t('landing.nav_features'), path: "/features" },
        { name: t('landing.nav_pricing'), path: "/pricing" },
        { name: t('landing.nav_faq'), path: "/faq" },
        { name: t('landing.nav_contact'), path: "/contact" },
    ];

    return (
        <div className="min-h-screen flex flex-col bg-slate-50 dark:bg-slate-950 transition-colors duration-300">
            {/* Header */}
            <header className="sticky top-0 z-50 w-full backdrop-blur-md bg-white/70 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800">
                <div className="container mx-auto px-4 h-16 flex items-center justify-between">
                    <Link to="/" className="flex items-center gap-2 group">
                        <VaultFlowIcon className="w-8 h-8 drop-shadow-sm group-hover:scale-110 transition-transform" />
                        <span className="font-bold text-xl tracking-tight text-slate-900 dark:text-white md:hidden lg:block">
                            {t('landing.title')}
                        </span>
                    </Link>

                    {/* Desktop Nav */}
                    <nav className="hidden md:flex items-center gap-8">
                        {navLinks.map((link) => (
                            <Link
                                key={link.path}
                                to={link.path}
                                className={`text-sm font-medium transition-colors hover:text-emerald-600 dark:hover:text-emerald-400 ${location.pathname === link.path
                                    ? "text-emerald-600 dark:text-emerald-400"
                                    : "text-slate-600 dark:text-slate-400"
                                    }`}
                            >
                                {link.name}
                            </Link>
                        ))}
                    </nav>

                    {/* Tablet Settings Dropdown (md only) */}
                    <div className="hidden md:flex lg:hidden items-center gap-4">
                        <Dropdown
                            align="right"
                            width="w-64"
                            trigger={
                                <div className="p-2 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors cursor-pointer">
                                    <Settings size={20} />
                                </div>
                            }
                        >
                            <div className="p-4 flex flex-col gap-4">
                                <div className="flex items-center justify-between">
                                    <span className="text-sm font-medium text-slate-700 dark:text-slate-300">
                                        {t('landing.settings_language')}
                                    </span>
                                    <LanguageToggle />
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-sm font-medium text-slate-700 dark:text-slate-300">
                                        {t('landing.settings_theme')}
                                    </span>
                                    <ThemeToggle />
                                </div>
                            </div>
                        </Dropdown>
                    </div>

                    {/* Desktop Settings Toggles (lg only) */}
                    <div className="hidden lg:flex items-center gap-4">
                        <LanguageToggle />
                        <ThemeToggle />
                    </div>

                    <div className="hidden md:flex items-center gap-4 pl-4 border-l border-slate-200 dark:border-slate-800">
                        <Button
                            size="sm"
                            color="slate"
                            onClick={() => navigate('/app')}
                            icon={<LogIn size={16} />}
                        >
                            {t('landing.nav_login')}
                        </Button>
                    </div>

                    {/* Mobile Menu Button */}
                    <div className="flex items-center gap-4 md:hidden">
                        <button
                            onClick={() => setIsMenuOpen(!isMenuOpen)}
                            className="p-2 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors"
                        >
                            {isMenuOpen ? <X size={24} /> : <Menu size={24} />}
                        </button>
                    </div>
                </div>

                {/* Mobile Menu Sidebar */}
                <OffCanvas
                    isOpen={isMenuOpen}
                    onClose={() => setIsMenuOpen(false)}
                    position="right"
                    title={t('landing.nav_menu')}
                >
                    <div className="flex flex-col gap-4">
                        {navLinks.map((link) => (
                            <Link
                                key={link.path}
                                to={link.path}
                                className={`text-lg font-medium py-3 px-4 rounded-xl transition-colors ${location.pathname === link.path
                                    ? "bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400"
                                    : "text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800"
                                    }`}
                            >
                                {link.name}
                            </Link>
                        ))}
                        <div className="h-px bg-slate-200 dark:bg-slate-800 my-2" />
                        <div className="flex flex-col gap-3">
                            <Button
                                fullWidth
                                variant="secondary"
                                onClick={() => navigate('/login')}
                            >
                                {t('landing.nav_login')}
                            </Button>
                            <Button
                                fullWidth
                                onClick={() => navigate('/app')}
                            >
                                {t('landing.nav_start')}
                            </Button>
                        </div>

                        <div className="mt-auto pt-8 flex items-center justify-between border-t border-slate-100 dark:border-slate-800">
                            <span className="text-sm text-slate-400">Personalizza</span>
                            <div className="flex items-center gap-2">
                                <LanguageToggle />
                                <ThemeToggle />
                            </div>
                        </div>
                    </div>
                </OffCanvas>
            </header>

            {/* Main Content */}
            <main className="flex-1 w-full">
                {children}
            </main>

            {/* Footer */}
            <AppFooter variant="landing" />
        </div>
    );
};

export default LandingLayout;
