"use client";

import React, { useState, useRef, useEffect } from "react";
import { createPortal } from "react-dom";
import { ChevronDown } from "lucide-react";

interface DropdownProps {
  /** The element that triggers the dropdown */
  trigger: React.ReactNode;
  /** Dropdown content */
  children: React.ReactNode;
  /** Alignment of the dropdown menu */
  align?: "left" | "right";
  /** Width class for the dropdown menu */
  width?: string;
  /** Styling for the container */
  className?: string;
  /** Whether the dropdown is disabled */
  disabled?: boolean;
}

/**
 * Generic Dropdown Component
 * Handles open/close state, click outside, and positioning.
 * Usage:
 * <Dropdown trigger={<Button>Open</Button>}>
 *   <div className="p-2">Content</div>
 * </Dropdown>
 */
const Dropdown: React.FC<DropdownProps> = ({
  trigger,
  children,
  align = "left",
  width = "w-56",
  className = "",
  disabled = false,
}) => {
  const [isOpen, setIsOpen] = useState(false);
  const triggerRef = useRef<HTMLDivElement>(null);
  const [coords, setCoords] = useState({ top: 0, left: 0 });

  useEffect(() => {
    const handleResize = () => {
      if (isOpen && triggerRef.current) {
        const rect = triggerRef.current.getBoundingClientRect();
        setCoords({
          top: rect.bottom, // Use viewport coordinates for fixed position
          left: align === "left" ? rect.left : rect.right,
        });
      }
    };

    window.addEventListener("resize", handleResize);
    window.addEventListener("scroll", handleResize, true);

    return () => {
      window.removeEventListener("resize", handleResize);
      window.removeEventListener("scroll", handleResize, true);
    };
  }, [isOpen, align]);

  // Re-implementing click outside correctly with Portal
  // We need a ref for the dropdown content which is in the portal.
  const contentRef = useRef<HTMLDivElement>(null);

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

  const updateCoords = () => {
    if (triggerRef.current) {
      const rect = triggerRef.current.getBoundingClientRect();
      setCoords({
        top: rect.bottom,
        left: align === "left" ? rect.left : rect.right,
      });
    }
  };

  const handleToggle = () => {
    if (!disabled) {
      if (!isOpen) {
        updateCoords();
      }
      setIsOpen(!isOpen);
    }
  };

  // Calculate style for fixed positioning (simplistic)
  // Logic: top is rect.bottom. left is rect.left (if align left) or rect.right - width (if align right is tricky with classes)
  // Since we use Tailwind 'w-56', we don't know pixel width easily for right alignment calculation unless we measure.
  // For 'right' alignment with fixed position, it's easier to use 'left' and 'transform -translate-x-100' or similar, OR set 'right' style property if we knew viewport width.
  // Simplified: standard approach uses 'left' and 'top' styles.

  const portalContent = isOpen && (
    <div
      ref={contentRef}
      style={{
        position: "fixed",
        top: coords.top + 8, // mt-2 equivalent
        left: align === "left" ? coords.left : undefined,
        right: align === "right" ? window.innerWidth - coords.left : undefined,
        zIndex: 9999,
      }}
      className={`${width} bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl overflow-hidden`}
    >
      <div onClick={() => setIsOpen(false)}>{children}</div>
    </div>
  );

  return (
    <div className={`relative ${className}`}>
      <div ref={triggerRef} onClick={handleToggle} className="cursor-pointer">
        {trigger}
      </div>
      {isOpen && createPortal(portalContent, document.body)}
    </div>
  );
};

export default Dropdown;
