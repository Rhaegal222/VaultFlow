/**
 * AuctionContext - Centralized auction management
 * 
 * Extracted from FinanceContext as part of VaultFlow 2025 refactoring.
 * Handles auction tracking for property/item bidding platforms.
 * 
 * @module AuctionContext
 * @version 1.0.0
 */

import React, { createContext, useContext, useState, ReactNode, useCallback } from "react";
import { AuctionItem } from "../types";

// ============================================================================
// TYPES
// ============================================================================

interface AuctionContextType {
  auctions: AuctionItem[];
  addAuction: (auction: AuctionItem) => void;
  updateAuction: (auction: AuctionItem) => void;
  removeAuction: (id: string) => void;
}

// ============================================================================
// CONTEXT
// ============================================================================

const AuctionContext = createContext<AuctionContextType | undefined>(undefined);

// ============================================================================
// PROVIDER
// ============================================================================

interface AuctionProviderProps {
  children: ReactNode;
}

export const AuctionProvider: React.FC<AuctionProviderProps> = ({ children }) => {
  const [auctions, setAuctions] = useState<AuctionItem[]>([]);

  const addAuction = useCallback((auction: AuctionItem) => {
    setAuctions((prev) => [...prev, auction]);
  }, []);

  const updateAuction = useCallback((auction: AuctionItem) => {
    setAuctions((prev) =>
      prev.map((a) => (a.id === auction.id ? auction : a))
    );
  }, []);

  const removeAuction = useCallback((id: string) => {
    setAuctions((prev) => prev.filter((a) => a.id !== id));
  }, []);

  return (
    <AuctionContext.Provider
      value={{
        auctions,
        addAuction,
        updateAuction,
        removeAuction,
      }}
    >
      {children}
    </AuctionContext.Provider>
  );
};

// ============================================================================
// HOOK
// ============================================================================

export const useAuctions = () => {
  const context = useContext(AuctionContext);
  if (!context) {
    throw new Error("useAuctions must be used within an AuctionProvider");
  }
  return context;
};

export default AuctionContext;
