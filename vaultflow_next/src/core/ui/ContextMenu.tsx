"use client";

import React, { useEffect, useRef } from "react";
import { createPortal } from "react-dom";

export interface ContextMenuItem {
  label: string;
  icon?: React.ReactNode;
  onClick: () => void;
  variant?: "default" | "destructive";
  disabled?: boolean;
}

interface ContextMenuProps {
  isOpen: boolean;
  onClose: () => void;
  position: { x: number; y: number };
  items: ContextMenuItem[];
}

const ContextMenu: React.FC<ContextMenuProps> = ({
  isOpen,
  onClose,
  position,
  items,
}) => {
  const menuRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(event.target as Node)) {
        onClose();
      }
    };

    if (isOpen) {
      document.addEventListener("mousedown", handleClickOutside);
    }
    return () => {
      document.removeEventListener("mousedown", handleClickOutside);
    };
  }, [isOpen, onClose]);

  if (!isOpen) return null;

  // Portal to body to avoid z-index/overflow issues and ensure correct positioning
  return createPortal(
    <div
      ref={menuRef}
      className="fixed z-50 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-slate-200 dark:border-slate-800 p-1 min-w-[200px] animate-in fade-in zoom-in-95 duration-100"
      style={{
        top: position.y,
        left: position.x,
        // Ensure menu doesn't go offscreen (basic implementation, can be enhanced)
        transform:
          window.innerWidth - position.x < 220 ? "translateX(-100%)" : "none",
      }}
    >
      {items.map((item, index) => (
        <button
          key={index}
          onClick={() => {
            if (!item.disabled) {
              item.onClick();
              onClose();
            }
          }}
          disabled={item.disabled}
          className={`w-full text-left flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors ${
            item.variant === "destructive"
              ? "text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/20"
              : "text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
          } ${item.disabled ? "opacity-50 cursor-not-allowed" : ""}`}
        >
          {item.icon && <span className="opacity-70">{item.icon}</span>}
          {item.label}
        </button>
      ))}
    </div>,
    document.body
  );
};

export default ContextMenu;
