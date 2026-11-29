"use client";

import React, { useState, useRef, useEffect } from "react";
import { createPortal } from "react-dom";
import { Clock, Check } from "lucide-react";

interface TimePickerProps {
  label?: string;
  value?: string; // HH:mm
  onChange: (value: string) => void;
  className?: string;
  disabled?: boolean;
  size?: "sm" | "md" | "lg";
}

const TimePicker: React.FC<TimePickerProps> = ({
  label,
  value,
  onChange,
  className = "",
  disabled = false,
  size = "md",
}) => {
  const [isOpen, setIsOpen] = useState(false);
  const triggerRef = useRef<HTMLDivElement>(null);
  const contentRef = useRef<HTMLDivElement>(null);
  const [coords, setCoords] = useState({ top: 0, left: 0, width: 0 });

  const sizeStyles = {
    sm: "px-3 py-1.5 text-sm",
    md: "px-4 py-2.5 text-sm",
    lg: "px-5 py-3 text-base",
  };

  // Parsing value
  const [hours, minutes] = (value || "00:00").split(":").map(Number);

  // Positioning Logic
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

  const toggleOpen = () => {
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
    if (isOpen) document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, [isOpen]);

  // Lists
  const hoursList = Array.from({ length: 24 }, (_, i) => i);
  const minutesList = Array.from({ length: 12 }, (_, i) => i * 5); // 0, 5, 10...

  const handleHourClick = (h: number) => {
    const m = isNaN(minutes) ? 0 : minutes;
    onChange(
      `${h.toString().padStart(2, "0")}:${m.toString().padStart(2, "0")}`
    );
  };

  const handleMinuteClick = (m: number) => {
    const h = isNaN(hours) ? 0 : hours;
    onChange(
      `${h.toString().padStart(2, "0")}:${m.toString().padStart(2, "0")}`
    );
  };

  const portalContent = isOpen && (
    <div
      ref={contentRef}
      style={{
        position: "fixed", // Fixed positioning to escape modals
        top: coords.top + 4,
        left: coords.left,
        zIndex: 9999,
      }}
      className="flex bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl h-60 overflow-hidden w-48"
    >
      {/* Hours Column */}
      <div className="flex-1 overflow-y-auto border-r border-slate-100 dark:border-slate-800 scrollbar-thin">
        <div className="px-3 py-2 text-xs font-bold text-slate-400 uppercase tracking-wider sticky top-0 bg-white dark:bg-slate-900 z-10 border-b border-slate-100 dark:border-slate-800">
          Ore
        </div>
        {hoursList.map((h) => (
          <button
            key={h}
            onClick={() => handleHourClick(h)}
            className={`
              w-full text-left px-4 py-2 text-sm flex items-center justify-between
              ${
                h === hours
                  ? "bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 font-medium"
                  : "text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
              }
            `}
          >
            {h.toString().padStart(2, "0")}
            {h === hours && <Check size={14} />}
          </button>
        ))}
      </div>

      {/* Minutes Column */}
      <div className="flex-1 overflow-y-auto scrollbar-thin">
        <div className="px-3 py-2 text-xs font-bold text-slate-400 uppercase tracking-wider sticky top-0 bg-white dark:bg-slate-900 z-10 border-b border-slate-100 dark:border-slate-800">
          Min
        </div>
        {minutesList.map((m) => (
          <button
            key={m}
            onClick={() => handleMinuteClick(m)}
            className={`
              w-full text-left px-4 py-2 text-sm flex items-center justify-between
              ${
                m === minutes
                  ? "bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 font-medium"
                  : "text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
              }
            `}
          >
            {m.toString().padStart(2, "0")}
            {m === minutes && <Check size={14} />}
          </button>
        ))}
      </div>
    </div>
  );

  return (
    <div className={`relative ${className}`}>
      {label && (
        <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
          {label}
        </label>
      )}
      <div
        ref={triggerRef}
        onClick={toggleOpen}
        className={`
          flex items-center justify-between w-full
          bg-white dark:bg-slate-900 
          border border-slate-300 dark:border-slate-700
          rounded-xl
          text-slate-900 dark:text-white
          focus-within:ring-2 focus-within:ring-blue-500/30 focus-within:border-blue-500
          hover:border-slate-400 dark:hover:border-slate-600
          transition-all cursor-pointer
          ${disabled ? "opacity-50 cursor-not-allowed" : ""}
          ${sizeStyles[size]}
        `}
      >
        <span>{value || "00:00"}</span>
        <Clock size={16} className="text-slate-400" />
      </div>
      {isOpen && createPortal(portalContent, document.body)}
    </div>
  );
};

export default TimePicker;
