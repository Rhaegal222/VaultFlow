"use client";

import React from "react";
import { Eye, EyeOff } from "lucide-react";
import { usePrivacy } from "../context/PrivacyContext";

const PrivacyToggle = () => {
  const { isPrivacyMode, togglePrivacy } = usePrivacy();

  return (
    <button
      onClick={togglePrivacy}
      className="bg-white dark:bg-slate-900 p-2 rounded-full border border-slate-200 dark:border-slate-800 hover:text-slate-900 dark:hover:text-white text-slate-500 dark:text-slate-400 transition-colors duration-300 flex items-center justify-center"
      aria-label="Toggle Privacy Mode"
      title={isPrivacyMode ? "Show Values" : "Hide Sensitive Values"}
    >
      {isPrivacyMode ? <EyeOff size={18} /> : <Eye size={18} />}
    </button>
  );
};

export default PrivacyToggle;
