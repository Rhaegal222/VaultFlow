import React from 'react';

interface IconProps {
  className?: string;
  size?: number;
}

export const VaultFlowIcon: React.FC<IconProps> = ({ className = "", size = 32 }) => {
  return (
    <svg 
      width={size} 
      height={size} 
      viewBox="0 0 32 32" 
      fill="none" 
      xmlns="http://www.w3.org/2000/svg" 
      className={className}
    >
      {/* Lock Body - Slate Vault */}
      <path 
        d="M6 14H26V26C26 28.2091 24.2091 30 22 30H10C7.79086 30 6 28.2091 6 26V14Z" 
        className="fill-slate-900 dark:fill-white" 
      />
      
      {/* Shackle turning into Growth Arrow - Emerald Flow */}
      <path 
        fillRule="evenodd" 
        clipRule="evenodd" 
        d="M10 14V10C10 6.68629 12.6863 4 16 4H18.5C19.8807 4 21 2.88071 21 1.5C21 0.671573 20.3284 0 19.5 0H16C10.4772 0 6 4.47715 6 10V14H10ZM24.2929 5.29289C24.6834 4.90237 25.3166 4.90237 25.7071 5.29289L29.7071 9.29289C30.0976 9.68342 30.0976 10.3166 29.7071 10.7071L25.7071 14.7071C25.3166 15.0976 24.6834 15.0976 24.2929 14.7071C23.9024 14.3166 23.9024 13.6834 24.2929 13.2929L26.5858 11H19.5C18.1193 11 17 9.88071 17 8.5C17 7.11929 18.1193 6 19.5 6H26.5858L24.2929 5.29289Z" 
        className="fill-emerald-500" 
      />
      
      {/* Dynamic Graph Line cut into the lock body */}
      <path 
        d="M11 24L15 20L19 23L23 18" 
        stroke="currentColor" 
        strokeWidth="2.5" 
        strokeLinecap="round" 
        strokeLinejoin="round" 
        className="text-white dark:text-slate-900" 
      />
    </svg>
  );
};

export const VaultFlowLogo: React.FC<IconProps> = ({ className = "", size = 32 }) => {
  return (
    <div className={`flex items-center gap-2 ${className}`}>
      <VaultFlowIcon size={size} />
      <span className="font-sans font-bold tracking-tight text-slate-900 dark:text-white" style={{ fontSize: size * 0.75 }}>
        VaultFlow
      </span>
    </div>
  );
};