"use client";

import React from "react";
import { X } from "lucide-react";
import Button from "./Button";

interface ModalLayoutProps {
  /** Whether modal is visible */
  isOpen: boolean;
  /** Close handler */
  onClose: () => void;
  /** Modal title */
  title: string;
  /** Optional subtitle */
  subtitle?: string;
  /** Icon to display in header */
  icon?: React.ReactNode;
  /** Modal content */
  children: React.ReactNode;
  /** Footer content (typically buttons) */
  footer?: React.ReactNode;
  /** Modal width */
  size?: "sm" | "md" | "lg" | "xl";
}

/**
 * Unified Modal Layout Component
 * Provides consistent structure for all modals
 */
const ModalLayout: React.FC<ModalLayoutProps> = ({
  isOpen,
  onClose,
  title,
  subtitle,
  icon,
  children,
  footer,
  size = "md",
}) => {
  if (!isOpen) return null;

  const sizeStyles = {
    sm: "max-w-sm",
    md: "max-w-lg",
    lg: "max-w-2xl",
    xl: "max-w-4xl",
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-200">
      <div
        className={`bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full ${sizeStyles[size]} shadow-2xl overflow-hidden flex flex-col max-h-[90vh] animate-in zoom-in-95 duration-200`}
      >
        {/* Header */}
        <div className="p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-white dark:bg-slate-900 shrink-0">
          <div className="flex items-center gap-3">
            {icon && (
              <span className="p-2 bg-slate-100 dark:bg-slate-800 rounded-xl text-blue-500 border border-slate-200 dark:border-slate-700/50">
                {icon}
              </span>
            )}
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {title}
              </h2>
              {subtitle && <p className="text-slate-400 text-sm">{subtitle}</p>}
            </div>
          </div>
          <Button
            onClick={onClose}
            variant="ghost"
            icon={<X size={20} />}
            className="text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-full w-auto h-auto p-2"
          />
        </div>

        {/* Body */}
        <div className="p-5 overflow-y-auto custom-scrollbar flex-1">
          {children}
        </div>

        {/* Footer */}
        {footer && <div className="shrink-0">{footer}</div>}
      </div>
    </div>
  );
};

export default ModalLayout;
