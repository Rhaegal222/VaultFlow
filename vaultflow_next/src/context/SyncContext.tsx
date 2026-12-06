"use client";

import React, {
  createContext,
  useContext,
  useState,
  useEffect,
  useCallback,
} from "react";
import {
  CloudProvider,
  SyncStatus,
  CloudUser,
} from "../services/cloud/cloudService";
import { GoogleDriveProvider } from "../services/cloud/googleDriveProvider";
import { useFinance } from "./FinanceContext"; // Assuming we make a hook export
import { AppConfiguration } from "../types";

// Conflict Resolution Types
export interface SyncConflict {
  localValues: { timestamp: number; deviceId?: string };
  cloudValues: { timestamp: number; deviceId?: string };
  cloudContent: string; // The full cloud backup content
}

interface SyncContextType {
  status: SyncStatus;
  user: CloudUser | null;
  config: SyncConfiguration;
  conflict: SyncConflict | null;

  connect: (clientId: string) => Promise<void>;
  disconnect: () => Promise<void>;
  sync: () => Promise<void>;
  resolveConflict: (choice: "LOCAL" | "CLOUD") => void;
  updateConfig: (cfg: Partial<SyncConfiguration>) => void;
  initialize: () => void;
  loadFromCloud: (clientId: string) => Promise<boolean>;
}

interface SyncConfiguration {
  provider: "GOOGLE_DRIVE";
  clientId: string;
  autoSync: boolean;
  deviceId: string;
}

// We need to export useFinance from FinanceContext if not already
// Or we import Context directly. Let's assume usage of hook if standard pattern.
// But FinanceContext.tsx didn't export useFinance. I should fix that or use useContext(FinanceContext).
import { FinanceContext } from "./FinanceContext"; // I will fix export in next step if needed

const generateUUID = (): string => {
  if (typeof crypto !== "undefined" && crypto.randomUUID) {
    return crypto.randomUUID();
  }
  // Fallback for non-secure contexts
  return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    const v = c === "x" ? r : (r & 0x3) | 0x8;
    return v.toString(16);
  });
};

const SyncContext = createContext<SyncContextType | undefined>(undefined);

export const SyncProvider: React.FC<{ children: React.ReactNode }> = ({
  children,
}) => {
  // Access Finance Context
  // logic: We need exportSession() and loadSession()
  // logic: isDirty tells us if we have local changes pending
  const finance = useContext(FinanceContext);

  if (!finance)
    throw new Error("SyncProvider must be used within FinanceProvider");

  const { exportSession, loadSession, isDirty, setDirty, sessionActive } =
    finance;

  // Internal State
  const [providerInstance] = useState<CloudProvider>(new GoogleDriveProvider());
  const [status, setStatus] = useState<SyncStatus>({ state: "IDLE" });
  const [user, setUser] = useState<CloudUser | null>(null);
  const [conflict, setConflict] = useState<SyncConflict | null>(null);

  // Configuration Persistence
  const [config, setConfig] = useState<SyncConfiguration>(() => {
    // Server render (Next.js): no localStorage; the client re-runs this initializer.
    const saved =
      typeof window !== "undefined"
        ? localStorage.getItem("vf_sync_config")
        : null;
    // Check for environment variable configuration
    const envClientId = process.env.NEXT_PUBLIC_GOOGLE_CLIENT_ID || "";

    if (saved) {
      const parsed = JSON.parse(saved);
      // If we have an Env Var and the saved config has none (or different?), priority?
      // Usually Env Var overrides or provides default.
      // Let's use Env Var as default if saved is empty.
      return {
        ...parsed,
        clientId: parsed.clientId || envClientId,
      };
    }

    return {
      provider: "GOOGLE_DRIVE",
      clientId: envClientId,
      autoSync: false,
      deviceId: generateUUID(), // Unique ID for this device
    };
  });

  const updateConfig = (cfg: Partial<SyncConfiguration>) => {
    setConfig((prev) => {
      const next = { ...prev, ...cfg };
      localStorage.setItem("vf_sync_config", JSON.stringify(next));
      return next;
    });
  };

  const initialize = useCallback(async () => {
    if (config.clientId) {
      try {
        await providerInstance.initialize(config.clientId);
        // Try silent login check (not full login which pops up)
        // GIS doesn't have silent login easily without user interaction or cached token.
        // We defer login to explicit "Connect" action or first sync attempt if previously authorized?
        // Actually, we can check if gapi has token if stored, but it expires.
        // We reset to IDLE.
      } catch (e) {
        console.error("Sync Init Failed", e);
        setStatus({ state: "ERROR", error: "Init Failed" });
      }
    }
  }, [config.clientId, providerInstance]);

  const connect = async (clientId: string) => {
    updateConfig({ clientId });
    try {
      await providerInstance.initialize(clientId);
      await providerInstance.login();
      setUser(providerInstance.user);
      setStatus({ state: "IDLE" });
    } catch (e) {
      console.error(e);
      setStatus({ state: "ERROR", error: "Auth Failed" });
    }
  };

  const disconnect = async () => {
    await providerInstance.logout();
    setUser(null);
    updateConfig({ clientId: "", autoSync: false }); // Reset sensitive config? Maybe keep ID but disable.
  };

  const sync = async () => {
    if (!providerInstance.isAuthenticated) {
      // Try to login if we have clientId
      if (config.clientId) {
        try {
          await providerInstance.login();
          setUser(providerInstance.user);
        } catch (e) {
          setStatus({ state: "ERROR", error: "Login Required" });
          return;
        }
      } else {
        setStatus({ state: "ERROR", error: "Client ID missing" });
        return;
      }
    }

    setStatus({ state: "SYNCING" });

    try {
      // 1. Get Local Data State
      const localData = exportSession();
      const localMeta = localData.meta;

      // 2. Check Cloud State
      const backups = await providerInstance.listBackups();
      const backupFile = backups.find((b) => b.name === "vaultflow_data.json");

      if (!backupFile) {
        // Case A: No cloud backup -> Push Local
        await pushToCloud(localData);
      } else {
        // Case B: Cloud backup exists -> Compare
        // We must download strictly to check the timestamp inside meta?
        // Optimization: ListBackups returned metadata, but clientTimestamp was 0 placeholder.
        // We download to be safe and get correct conflict info.

        const content = await providerInstance.downloadFile(backupFile.id);
        const cloudData = JSON.parse(content);

        const cloudTs = cloudData.meta?.timestamp || 0;
        const localTs = localMeta.timestamp;

        // Tolerance for clock skew: 1 second?
        if (cloudTs > localTs) {
          // Cloud is NEWER
          if (isDirty) {
            // Conflict! Local has unsaved changes but cloud is newer.
            setConflict({
              localValues: { timestamp: localTs },
              cloudValues: { timestamp: cloudTs },
              cloudContent: content,
            });
            setStatus({ state: "IDLE", error: "Conflict Detected" });
            return;
          } else {
            // Safe to pull (Local clean, Cloud newer)
            loadSession(cloudData);
            setStatus({ state: "IDLE", lastSyncTime: Date.now() });
          }
        } else if (localTs > cloudTs) {
          // Local is NEWER -> Push
          await pushToCloud(localData);
        } else {
          // Up to date
          setStatus({ state: "IDLE", lastSyncTime: Date.now() });
        }
      }
    } catch (e: any) {
      console.error(e);
      setStatus({ state: "ERROR", error: e.message || "Sync Failed" });
    }
  };

  const pushToCloud = async (data: any) => {
    const json = JSON.stringify(data);
    await providerInstance.uploadFile(json, "vaultflow_data.json");
    setStatus({ state: "IDLE", lastSyncTime: Date.now() });
    // Update local dirty state?
    // Usually dirty means unsaved to disk. Here it means unsaved to cloud?
    // FinanceContext handles isDirty for "session changes".
    // We don't interact with setDirty(false) here because that refers to local persistence usually?
    // Actually, FinanceContext isDirty is about "changes since load".
    // If we sync, we technically "saved" to cloud.
    // Ideally we should setDirty(false) IF the user considers cloud authoritative storage.
    // For now, let's leave it decoupled.
  };

  const resolveConflict = (choice: "LOCAL" | "CLOUD") => {
    if (!conflict) return;

    if (choice === "LOCAL") {
      // Force Push
      const localData = exportSession();
      // Update timestamp to now to win future conflicts
      localData.meta.timestamp = Date.now();
      pushToCloud(localData);
    } else {
      // Accept Cloud
      const cloudData = JSON.parse(conflict.cloudContent);
      loadSession(cloudData);
      setStatus({ state: "IDLE", lastSyncTime: Date.now() });
    }
    setConflict(null);
  };

  // Auto-Sync Hook
  useEffect(() => {
    if (config.autoSync && sessionActive && !isDirty) {
      // If we just loaded and have auto-sync, maybe we pull?
      // Or if we save (isDirty becomes true -> false?), we push?
      // Implementing robust auto-sync is complex.
      // Simple version: Sync on mount (already handled by manual trigger?) or interval?
      // Let's rely on manual sync setup for now or simple interval.
      const interval = setInterval(() => {
        // Only sync if IDLE
        if (status.state === "IDLE") {
          sync();
        }
      }, 60000); // Check every minute
      return () => clearInterval(interval);
    }
  }, [config.autoSync, sessionActive, status.state]);

  // Init
  useEffect(() => {
    initialize();
  }, [initialize]);

  const loadFromCloud = async (clientId: string): Promise<boolean> => {
    updateConfig({ clientId });
    try {
      await providerInstance.initialize(clientId);
      await providerInstance.login();
      setUser(providerInstance.user);

      const backups = await providerInstance.listBackups();
      const backupFile = backups.find((b) => b.name === "vaultflow_data.json");

      if (backupFile) {
        const content = await providerInstance.downloadFile(backupFile.id);
        const cloudData = JSON.parse(content);
        loadSession(cloudData);
        setStatus({ state: "IDLE", lastSyncTime: Date.now() });
        return true;
      } else {
        // Connected but no file
        return false;
      }
    } catch (e) {
      console.error(e);
      setStatus({ state: "ERROR", error: "Cloud Load Failed" });
      throw e;
    }
  };

  return (
    <SyncContext.Provider
      value={{
        status,
        user,
        config,
        conflict,
        connect,
        disconnect,
        sync,
        resolveConflict,
        updateConfig,
        initialize,
        loadFromCloud,
      }}
    >
      {children}
    </SyncContext.Provider>
  );
};

export const useSync = () => {
  const context = useContext(SyncContext);
  if (!context) throw new Error("useSync must be used within SyncProvider");
  return context;
};
