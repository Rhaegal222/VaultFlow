import React from 'react';
import { APP_METADATA } from '../../constants';

interface AppFooterProps {
  className?: string;
  variant?: 'simple' | 'detailed';
}

const AppFooter: React.FC<AppFooterProps> = ({ className = "", variant = 'simple' }) => {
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