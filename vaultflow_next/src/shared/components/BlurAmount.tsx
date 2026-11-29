"use client";

/**
 * BlurAmount Component
 *
 * Wraps currency/amount display and blurs it when privacy mode is active.
 */

import React, { ReactNode } from "react";
import { usePrivacy } from "../../context/PrivacyContext";
import { PRIVACY_MASK } from "../utils";

interface BlurAmountProps {
  /** The content to display (usually formatted currency) */
  children: ReactNode;
  /** Additional CSS classes */
  className?: string;
  /** Placeholder text when blurred (default: PRIVACY_MASK) */
  placeholder?: string;
}

/**
 * BlurAmount - Wraps financial amounts and blurs them in privacy mode
 *
 * Usage:
 * <BlurAmount>{formatCurrency(1560.99)}</BlurAmount>
 */
const BlurAmount: React.FC<BlurAmountProps> = ({
  children,
  className = "",
  placeholder = PRIVACY_MASK,
}) => {
  const { isPrivacyMode } = usePrivacy();

  if (isPrivacyMode) {
    return (
      <span
        className={`select-none text-slate-400 dark:text-slate-600 ${className}`}
        aria-label="Hidden amount"
      >
        {placeholder}
      </span>
    );
  }

  return <span className={className}>{children}</span>;
};

export default BlurAmount;
