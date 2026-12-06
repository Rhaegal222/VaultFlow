export interface CloudUser {
  name: string;
  email: string;
  picture?: string;
}

export interface SyncStatus {
  state: "IDLE" | "SYNCING" | "ERROR" | "CONFLICT";
  lastSyncTime?: number;
  error?: string;
}

export interface CloudBackup {
  id: string;
  name: string;
  modifiedTime: string;
}

export interface CloudProvider {
  user: CloudUser | null;
  isAuthenticated: boolean;
  initialize(clientId: string): Promise<void>;
  login(): Promise<void>;
  logout(): Promise<void>;
  listBackups(): Promise<CloudBackup[]>;
  downloadFile(fileId: string): Promise<string>;
  uploadFile(content: string, filename: string): Promise<void>;
}
