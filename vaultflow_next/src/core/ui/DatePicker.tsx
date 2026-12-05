"use client";

import React, { useState, useRef, useEffect } from "react";
import { createPortal } from "react-dom";
import {
  format,
  startOfMonth,
  endOfMonth,
  eachDayOfInterval,
  getDay,
  addMonths,
  subMonths,
  isSameDay,
  isToday,
  parseISO,
} from "date-fns";
import { it } from "date-fns/locale";
import {
  Calendar as CalendarIcon,
  ChevronLeft,
  ChevronRight,
  X,
} from "lucide-react";

interface DatePickerProps {
  label?: string;
  value?: string; // YYYY-MM-DD
  onChange: (value: string) => void;
  placeholder?: string;
  className?: string;
  minDate?: string;
  maxDate?: string;
  disabled?: boolean;
  size?: "sm" | "md" | "lg";
}

const DatePicker: React.FC<DatePickerProps> = ({
  label,
  value,
  onChange,
  placeholder = "gg/mm/aaaa",
  className = "",
  minDate,
  maxDate,
  disabled = false,
  size = "md",
}) => {
  const [isOpen, setIsOpen] = useState(false);
  const triggerRef = useRef<HTMLDivElement>(null);
  const contentRef = useRef<HTMLDivElement>(null);
  const [coords, setCoords] = useState({ top: 0, left: 0, width: 0 });

  const sizeStyles = {
    sm: "px-3 py-1.5 text-sm h-[34px]",
    md: "px-4 py-2.5 text-sm",
    lg: "px-5 py-3 text-base",
  };

  // Calendar State
  const [currentMonth, setCurrentMonth] = useState(new Date());

  // Initialize current month from value if present
  useEffect(() => {
    if (value) {
      const date = parseISO(value);
      if (!isNaN(date.getTime())) {
        setCurrentMonth(date);
      }
    }
  }, [value, isOpen]);

  // Positioning Logic (Same as Dropdown)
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

  // Calendar Logic
  const daysInMonth = eachDayOfInterval({
    start: startOfMonth(currentMonth),
    end: endOfMonth(currentMonth),
  });

  const firstDayOfMonth = getDay(startOfMonth(currentMonth));
  // Adjust for Monday start (0 is Sunday in date-fns, we want 0 to be Monday)
  // date-fns getDay: 0=Sun, 1=Mon, ..., 6=Sat
  // We want: 0=Mon, ..., 6=Sun
  const startDayOffset = firstDayOfMonth === 0 ? 6 : firstDayOfMonth - 1;

  const handleDaySelect = (day: Date) => {
    onChange(format(day, "yyyy-MM-dd"));
    setIsOpen(false);
  };

  const handleClear = (e: React.MouseEvent) => {
    e.stopPropagation();
    onChange("");
  };

  const nextMonth = () => setCurrentMonth(addMonths(currentMonth, 1));
  const prevMonth = () => setCurrentMonth(subMonths(currentMonth, 1));

  const weekDays = ["Lu", "Ma", "Me", "Gi", "Ve", "Sa", "Do"];

  const portalContent = isOpen && (
    <div
      ref={contentRef}
      style={{
        position: "fixed",
        top: coords.top + 4,
        left: coords.left,
        zIndex: 9999,
      }}
      className="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl w-72"
    >
      {/* Header */}
      <div className="flex items-center justify-between mb-4">
        <h3 className="font-bold text-slate-800 dark:text-slate-100 capitalize">
          {format(currentMonth, "MMMM yyyy", { locale: it })}
        </h3>
        <div className="flex gap-1">
          <button
            onClick={prevMonth}
            className="p-1 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg text-slate-600 dark:text-slate-300"
          >
            <ChevronLeft size={20} />
          </button>
          <button
            onClick={nextMonth}
            className="p-1 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg text-slate-600 dark:text-slate-300"
          >
            <ChevronRight size={20} />
          </button>
        </div>
      </div>

      {/* Weekdays */}
      <div className="grid grid-cols-7 mb-2">
        {weekDays.map((d) => (
          <div
            key={d}
            className="text-center text-xs font-semibold text-slate-400"
          >
            {d}
          </div>
        ))}
      </div>

      {/* Days */}
      <div className="grid grid-cols-7 gap-1">
        {Array.from({ length: startDayOffset }).map((_, i) => (
          <div key={`empty-${i}`} />
        ))}
        {daysInMonth.map((day) => {
          const isSelected = value ? isSameDay(day, parseISO(value)) : false;
          const isTodayDate = isToday(day);

          return (
            <button
              key={day.toISOString()}
              onClick={() => handleDaySelect(day)}
              className={`
                h-8 w-8 rounded-lg text-sm flex items-center justify-center transition-colors
                ${
                  isSelected
                    ? "bg-blue-600 text-white font-bold"
                    : isTodayDate
                    ? "text-blue-600 font-bold hover:bg-blue-50 dark:hover:bg-blue-900/20"
                    : "text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
                }
              `}
            >
              {format(day, "d")}
            </button>
          );
        })}
      </div>

      <div className="mt-4 flex justify-between border-t border-slate-100 dark:border-slate-800 pt-3">
        <button
          onClick={() => {
            onChange("");
            setIsOpen(false);
          }}
          className="text-xs text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 font-medium px-2 py-1 rounded"
        >
          Cancella
        </button>
        <button
          onClick={() => {
            const today = new Date();
            onChange(format(today, "yyyy-MM-dd"));
            setCurrentMonth(today);
            setIsOpen(false);
          }}
          className="text-xs text-blue-600 hover:text-blue-700 dark:hover:text-blue-400 font-bold px-2 py-1 rounded"
        >
          Oggi
        </button>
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
          group relative flex items-center justify-between w-full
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
        <span className={!value ? "text-slate-400" : ""}>
          {value ? format(parseISO(value), "dd/MM/yyyy") : placeholder}
        </span>
        <div className="flex items-center gap-2">
          {value && !disabled && (
            <div
              onClick={handleClear}
              className="p-1 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-full text-slate-400 transition-colors"
            >
              <X size={14} />
            </div>
          )}
          <CalendarIcon size={16} className="text-slate-400" />
        </div>
      </div>
      {isOpen && createPortal(portalContent, document.body)}
    </div>
  );
};

export default DatePicker;
