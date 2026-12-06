"use client";

import React from "react";
import { Info } from "lucide-react";

interface InfoBoxProps {
  children: React.ReactNode;
  variant?: "info" | "warning" | "success";
}

/**
 * InfoBox - Information callout for descriptions and tips
 */
const InfoBox: React.FC<InfoBoxProps> = ({ children, variant = "info" }) => {
  const variants = {
    info: "bg-blue-500/10 border-blue-500/20 text-blue-600 dark:text-blue-400",
    warning:
      "bg-amber-500/10 border-amber-500/20 text-amber-600 dark:text-amber-400",
    success:
      "bg-emerald-500/10 border-emerald-500/20 text-emerald-600 dark:text-emerald-400",
  };

  return (
    <div
      className={`p-4 rounded-xl border flex gap-3 text-sm ${variants[variant]}`}
    >
      <div className="shrink-0 mt-0.5">
        <Info size={16} />
      </div>
      <p className="leading-relaxed">{children}</p>
    </div>
  );
};

export default InfoBox;
