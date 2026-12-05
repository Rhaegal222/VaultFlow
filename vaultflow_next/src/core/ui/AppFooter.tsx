"use client";

import React from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from "@/core/routing";
import { APP_METADATA } from '../../constants';

interface AppFooterProps {
  className?: string;
  variant?: 'simple' | 'detailed' | 'landing';
}

const AppFooter: React.FC<AppFooterProps> = ({ className = "", variant = 'simple' }) => {
  const { t } = useTranslation();

  if (variant === 'landing') {
    return (
      <footer className={`border-t border-slate-200 dark:border-slate-800 py-12 ${className}`}>
        <div className="container mx-auto px-4">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
            {/* Brand */}
            <div>
              <h3 className="font-bold text-slate-900 dark:text-white mb-4">{APP_METADATA.NAME}</h3>
              <p className="text-sm text-slate-600 dark:text-slate-400">
                {t('footer.tagline')}
              </p>
            </div>

            {/* Product */}
            <div>
              <h4 className="font-semibold text-slate-900 dark:text-white mb-4">{t('footer.product')}</h4>
              <ul className="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                <li><Link to="/features" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.features')}</Link></li>
                <li><Link to="/pricing" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.pricing')}</Link></li>
                <li><Link to="/faq" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.faq')}</Link></li>
              </ul>
            </div>

            {/* Company */}
            <div>
              <h4 className="font-semibold text-slate-900 dark:text-white mb-4">{t('footer.company')}</h4>
              <ul className="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                <li><Link to="/about" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.about')}</Link></li>
                <li><Link to="/contact" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.contact')}</Link></li>
              </ul>
            </div>

            {/* Legal */}
            <div>
              <h4 className="font-semibold text-slate-900 dark:text-white mb-4">{t('footer.legal')}</h4>
              <ul className="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                <li><Link to="/privacy" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.privacy')}</Link></li>
                <li><Link to="/terms" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.terms')}</Link></li>
                <li><Link to="/cookies" className="hover:text-emerald-600 dark:hover:text-emerald-400">{t('footer.cookies')}</Link></li>
              </ul>
            </div>
          </div>

          <div className="pt-8 border-t border-slate-200 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4">
            <p className="text-sm text-slate-500">
              © {APP_METADATA.YEAR} {APP_METADATA.NAME}. {t('footer.rights')}
            </p>
            <p className="text-xs text-slate-400">
              v{APP_METADATA.VERSION} • {APP_METADATA.CODENAME}
            </p>
          </div>
        </div>
      </footer>
    );
  }

  return (
    <div className={`text-center text-slate-400 dark:text-slate-600 transition-colors ${className}`}>
      {variant === 'detailed' ? (
        <div className="flex flex-col gap-1 items-center">
          <p className="text-xs font-bold text-slate-500 dark:text-slate-500">
            {APP_METADATA.NAME} © {APP_METADATA.YEAR}
          </p>
          <p className="text-[10px] opacity-80">
            v{APP_METADATA.VERSION} • {APP_METADATA.CODENAME}
          </p>
        </div>
      ) : (
        <p className="text-[10px] font-medium opacity-70">
          v{APP_METADATA.VERSION} - {APP_METADATA.CODENAME}
        </p>
      )}
    </div>
  );
};

export default AppFooter;