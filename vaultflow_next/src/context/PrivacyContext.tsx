"use client";

/**
 * VaultFlow Privacy Context
 *
 * Provides privacy mode functionality to blur sensitive financial data
 * when using the app in public places.
 */

import React, {
  createContext,
  useContext,
  useState,
  useCallback,
  ReactNode,
} from "react";

interface PrivacyContextValue {
  /** Whether privacy mode is currently active */
  isPrivacyMode: boolean;
  /** Toggle privacy mode on/off */
  togglePrivacy: () => void;
  /** Enable privacy mode */
  enablePrivacy: () => void;
  /** Disable privacy mode */
  disablePrivacy: () => void;
}

const PrivacyContext = createContext<PrivacyContextValue | undefined>(
  undefined
);

interface PrivacyProviderProps {
  children: ReactNode;
}

export const PrivacyProvider: React.FC<PrivacyProviderProps> = ({
  children,
}) => {
  // Use sessionStorage to persist during session but not across browser restarts
  const [isPrivacyMode, setIsPrivacyMode] = useState<boolean>(() => {
    try {
      return sessionStorage.getItem("vf_privacy_mode") === "true";
    } catch {
      return false;
    }
  });

  const togglePrivacy = useCallback(() => {
    setIsPrivacyMode((prev) => {
      const newValue = !prev;
      try {
        sessionStorage.setItem("vf_privacy_mode", String(newValue));
      } catch {
        // Ignore sessionStorage errors
      }
      return newValue;
    });
  }, []);

  const enablePrivacy = useCallback(() => {
    setIsPrivacyMode(true);
    try {
      sessionStorage.setItem("vf_privacy_mode", "true");
    } catch {
      // Ignore
    }
  }, []);

  const disablePrivacy = useCallback(() => {
    setIsPrivacyMode(false);
    try {
      sessionStorage.setItem("vf_privacy_mode", "false");
    } catch {
      // Ignore
    }
  }, []);

  return (
    <PrivacyContext.Provider
      value={{
        isPrivacyMode,
        togglePrivacy,
        enablePrivacy,
        disablePrivacy,
      }}
    >
      {children}
    </PrivacyContext.Provider>
  );
};

export const usePrivacy = (): PrivacyContextValue => {
  const context = useContext(PrivacyContext);
  if (!context) {
    throw new Error("usePrivacy must be used within a PrivacyProvider");
  }
  return context;
};

export default PrivacyContext;
