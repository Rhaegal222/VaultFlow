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
      {/* 1. Archetto Slanciato (SOTTO) - Altezza 15px (1-16) */}
      {/* La punta destra finisce a y=16 per creare il gap di 3px dalla freccia */}
      <path
        d="M8 16V8.5C8 4.35786 11.3579 1 15.5 1C19.6421 1 23 4.35786 23 8.5V16"
        stroke="#10B981"
        strokeWidth="2.5"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="stroke-emerald-500"
      />

      {/* 2. Corpo del Lucchetto (SOTTO alla freccia) - Altezza 15px (16-31) */}
      <path
        d="M4 16.5C4 16.2239 4.22386 16 4.5 16H27.5C27.7761 16 28 16.2239 28 16.5V26.5C28 29.2614 25.7614 31.5 23 31.5H9C6.23858 31.5 4 29.2614 4 26.5V16.5Z"
        className="fill-slate-900 dark:fill-white"
      />

      {/* 3. Grafico interno (Centrato nel corpo basso) */}
      <path
        d="M9 25L13 21L17 24L23 19"
        stroke="currentColor"
        strokeWidth="2.2"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="text-white dark:text-slate-900"
      />

      {/* 4. Freccia (SOPRA al corpo) - Posizionata a y=19 (3px di overlap) */}
      <path
        d="M21 19H30M30 19L27 16M30 19L27 22"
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
