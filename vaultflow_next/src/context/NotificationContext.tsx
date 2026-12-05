"use client";

/**
 * NotificationContext - Centralized notification management
 * 
 * Extracted from FinanceContext as part of VaultFlow 2025 refactoring.
 * Handles all user-facing notifications (alerts, tips, milestones, tasks).
 * 
 * @module NotificationContext
 * @version 1.0.0
 */

import React, { createContext, useContext, useState, ReactNode, useCallback } from "react";
import { Notification } from "../types";

// ============================================================================
// TYPES
// ============================================================================

interface NotificationContextType {
  notifications: Notification[];
  addNotification: (type: Notification["type"], title: string, message: string) => void;
  markNotificationRead: (id: string) => void;
  clearNotifications: () => void;
  clearAllNotifications: () => void;
}

// ============================================================================
// CONTEXT
// ============================================================================

const NotificationContext = createContext<NotificationContextType | undefined>(undefined);

// ============================================================================
// PROVIDER
// ============================================================================

interface NotificationProviderProps {
  children: ReactNode;
}

export const NotificationProvider: React.FC<NotificationProviderProps> = ({ children }) => {
  const [notifications, setNotifications] = useState<Notification[]>([]);

  const addNotification = useCallback(
    (type: Notification["type"], title: string, message: string) => {
      const newNotif: Notification = {
        id: crypto.randomUUID(),
        type,
        title,
        message,
        isRead: false,
        timestamp: Date.now(),
      };
      setNotifications((prev) => [newNotif, ...prev]);
    },
    []
  );

  const markNotificationRead = useCallback((id: string) => {
    setNotifications((prev) =>
      prev.map((n) => (n.id === id ? { ...n, isRead: true } : n))
    );
  }, []);

  const clearNotifications = useCallback(() => {
    // Only clear read notifications
    setNotifications((prev) => prev.filter((n) => !n.isRead));
  }, []);

  const clearAllNotifications = useCallback(() => {
    setNotifications([]);
  }, []);

  return (
    <NotificationContext.Provider
      value={{
        notifications,
        addNotification,
        markNotificationRead,
        clearNotifications,
        clearAllNotifications,
      }}
    >
      {children}
    </NotificationContext.Provider>
  );
};

// ============================================================================
// HOOK
// ============================================================================

export const useNotifications = () => {
  const context = useContext(NotificationContext);
  if (!context) {
    throw new Error("useNotifications must be used within a NotificationProvider");
  }
  return context;
};

export default NotificationContext;
