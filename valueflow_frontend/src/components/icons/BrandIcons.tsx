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
      {/* Corpo della Cassaforte (Vault) */}
      <path
        d="M7 14C7 13.4477 7.44772 13 8 13H24C24.5523 13 25 13.4477 25 14V25C25 27.2091 23.2091 29 21 29H11C8.79086 29 7 27.2091 7 25V14Z"
        className="fill-slate-900 dark:fill-white"
      />

      {/* Linea di Crescita (dentro la cassaforte) */}
      <path
        d="M11 23L14.5 19.5L17.5 22.5L21 18"
        stroke="white"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="dark:stroke-slate-900"
      />

      {/* Grillo che diventa Freccia (Flow) */}
      <path
        d="M10 13V9C10 5.68629 12.6863 3 16 3C18.15 3 20.05 4.13 21.12 5.85M21.5 8.5H28.5M28.5 8.5L25.5 5.5M28.5 8.5L25.5 11.5"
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
