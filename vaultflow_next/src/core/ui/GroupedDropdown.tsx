"use client";

import React, { useState, useRef, useEffect } from "react";
import { createPortal } from "react-dom";
import { ChevronDown, Check } from "lucide-react";

interface DropdownOption {
  value: string;
  label: string;
  disabled?: boolean;
}

interface DropdownGroup {
  label: string;
  options: DropdownOption[];
}

interface GroupedDropdownProps {
  label?: string;
  value?: string;
  onChange: (value: string) => void;
  groups: DropdownGroup[];
  placeholder?: string;
  /** Width class for the dropdown button and menu */
  width?: string;
  className?: string;
  disabled?: boolean;
  /** Button size */
  size?: "sm" | "md" | "lg";
}

/**
 * GroupedDropdown Component
 * A custom dropdown that supports grouped options, mimicking a Select but with custom UI.
 * Replaces native <select> when custom styling is needed.
 */
const GroupedDropdown: React.FC<GroupedDropdownProps> = ({
  label,
  value,
  onChange,
  groups,
  placeholder = "Select...",
  width = "w-full",
  className = "",
  disabled = false,
  size = "md",
}) => {
  const [isOpen, setIsOpen] = useState(false);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const contentRef = useRef<HTMLDivElement>(null);
  const [coords, setCoords] = useState({ top: 0, left: 0, width: 0 });

  // Find selected label
  const selectedOption = groups
    .flatMap((g) => g.options)
    .find((opt) => opt.value === value);

  useEffect(() => {
    const handleResize = () => {
      if (isOpen && triggerRef.current) {
        const rect = triggerRef.current.getBoundingClientRect();
        setCoords({
          top: rect.bottom,
          left: rect.left,
          width: rect.width,
        });
      }
    };

    window.addEventListener("resize", handleResize);
    window.addEventListener("scroll", handleResize, true);

    return () => {
      window.removeEventListener("resize", handleResize);
      window.removeEventListener("scroll", handleResize, true);
    };
  }, [isOpen]);

  // Update coords synchronously on open
  const toggleDropdown = () => {
    if (disabled) return;

    if (!isOpen && triggerRef.current) {
      const rect = triggerRef.current.getBoundingClientRect();
      setCoords({
        top: rect.bottom,
        left: rect.left,
        width: rect.width,
      });
    }
    setIsOpen(!isOpen);
  };

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (
        triggerRef.current &&
        !triggerRef.current.contains(event.target as Node) &&
        contentRef.current &&
        !contentRef.current.contains(event.target as Node)
      ) {
        setIsOpen(false);
      }
    };

    if (isOpen) {
      document.addEventListener("mousedown", handleClickOutside);
    }
    return () => {
      document.removeEventListener("mousedown", handleClickOutside);
    };
  }, [isOpen]);

  const handleSelect = (optionValue: string) => {
    onChange(optionValue);
    setIsOpen(false);
  };

  const sizeStyles = {
    sm: "px-3 py-1.5 text-sm",
    md: "px-4 py-2.5 text-sm",
    lg: "px-5 py-3 text-base",
  };

  const portalContent = isOpen && (
    <div
      ref={contentRef}
      style={{
        position: "fixed",
        top: coords.top + 4, // mt-1 equivalent
        left: coords.left,
        width: coords.width,
        zIndex: 9999,
      }}
      className="max-h-60 overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl"
    >
      <div className="py-1">
        {groups.map((group, groupIndex) => (
          <div key={group.label}>
            {groupIndex > 0 && (
              <div className="h-px bg-slate-100 dark:bg-slate-800 my-1" />
            )}
            {group.label && (
              <div className="px-3 py-1.5 text-[10px] font-bold uppercase text-slate-400 tracking-wider">
                {group.label}
              </div>
            )}
            {group.options.map((option) => (
              <button
                key={option.value}
                type="button"
                disabled={option.disabled}
                onClick={() => handleSelect(option.value)}
                className={`
                  w-full text-left px-3 py-2 text-sm flex items-center justify-between
                  ${
                    option.value === value
                      ? "bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400"
                      : "text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                  }
                  disabled:opacity-50 disabled:cursor-not-allowed
                `}
              >
                <span className="truncate">{option.label}</span>
                {option.value === value && <Check size={14} />}
              </button>
            ))}
          </div>
        ))}
      </div>
    </div>
  );

  return (
    <div className={`relative ${width} ${className}`}>
      {label && (
        <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
          {label}
        </label>
      )}

      <button
        ref={triggerRef}
        type="button"
        onClick={toggleDropdown}
        disabled={disabled}
        className={`
          flex items-center justify-between
          w-full ${sizeStyles[size]}
          bg-white dark:bg-slate-900 
          border border-slate-300 dark:border-slate-700
          rounded-xl text-slate-900 dark:text-white
          focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500
          transition-all hover:border-slate-400 dark:hover:border-slate-600
          disabled:opacity-50 disabled:cursor-not-allowed
        `}
      >
        <span className="truncate">
          {selectedOption ? selectedOption.label : placeholder}
        </span>
        <ChevronDown
          size={16}
          className={`ml-2 text-slate-500 transition-transform duration-200 ${
            isOpen ? "rotate-180" : ""
          }`}
        />
      </button>

      {isOpen && createPortal(portalContent, document.body)}
    </div>
  );
};

export default GroupedDropdown;
