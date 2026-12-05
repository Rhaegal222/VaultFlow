"use client";

import React from "react";

interface IconProps {
  className?: string;
  size?: number;
}

export const VaultFlowIcon: React.FC<IconProps> = ({
  className = "",
  size = 32,
}) => {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 32 32"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      className={className}
    >
      {/* 1. Archetto Simmetrico (SOTTO) - Curva pulita senza gradini */}
      <path
        d="M8 16V10.5C8 6.91015 11.3579 4 15.5 4C19.6421 4 23 6.91015 23 10.5"
        stroke="#10B981"
        strokeWidth="2.5"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="stroke-emerald-500"
      />

      {/* 2. Corpo del Lucchetto (SOTTO alla freccia) */}
      <path
        d="M5 16H26C26.5523 16 27 16.4477 27 17V26.5C27 29.2614 24.7614 31.5 22 31.5H10C7.23858 31.5 5 29.2614 5 26.5V16Z"
        className="fill-slate-900 dark:fill-white"
      />

      {/* 3. Doppia Onda Spigolosa - Allineata al centro del corpo (y: 16-31.5) */}
      {/* Onda Superiore */}
      <path
        d="M9 24L13 21L17 23L22 20"
        stroke="currentColor"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="text-white dark:text-slate-900"
      />
      {/* Onda Inferiore - Distanza corretta di 3px */}
      <path
        d="M9 27L13 24L17 26L22 23"
        stroke="currentColor"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="text-white dark:text-slate-900"
      />

      {/* 4. Freccia (SOPRA al corpo) - Sovrapposizione bilanciata */}
      <path
        d="M20 14H30M30 14L27 11M30 14L27 17"
        stroke="#10B981"
        strokeWidth="2.5"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="stroke-emerald-500"
      />
    </svg>
  );
};

export const VaultFlowLogo: React.FC<IconProps> = ({
  className = "",
  size = 32,
}) => {
  return (
    <div className={`flex items-center gap-3 ${className}`}>
      <VaultFlowIcon size={size} />
      <span
        className="font-sans font-extrabold tracking-tight text-slate-900 dark:text-white"
        style={{ fontSize: size * 0.8 }}
      >
        Vault<span className="text-emerald-500">Flow</span>
      </span>
    </div>
  );
};
