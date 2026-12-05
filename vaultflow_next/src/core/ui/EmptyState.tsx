"use client";

import React from "react";
import { InboxIcon } from "lucide-react";

interface EmptyStateProps {
  message: string;
  icon?: React.ReactNode;
  action?: React.ReactNode;
}

/**
 * EmptyState - Placeholder for empty lists and data
 */
const EmptyState: React.FC<EmptyStateProps> = ({ message, icon, action }) => (
  <div className="text-center py-12 px-6 bg-slate-900/50 rounded-xl border-2 border-dashed border-slate-700">
    <div className="flex justify-center mb-4 text-slate-600">
      {icon || <InboxIcon size={40} strokeWidth={1.5} />}
    </div>
    <p className="text-slate-400 italic mb-4">{message}</p>
    {action && <div>{action}</div>}
  </div>
);

export default EmptyState;
