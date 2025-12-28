export interface CloudUser {
  name: string;
  email: string;
  photoUrl?: string;
}

export interface BackupMetadata {
  id: string; // File ID on cloud
  name: string;
  modifiedTime: string; // ISO String
  size: number;
  clientTimestamp: number; // Timestamp from the app's metadata
}

export interface CloudProvider {
  name: string;
  isAuthenticated: boolean;
  user: CloudUser | null;

  initialize(clientId: string): Promise<void>;
  login(): Promise<void>;
  logout(): Promise<void>;

  /**
   * Uploads the current session export to the cloud
   * @param data JSON string of the backup
   * @param filename Name of the file (e.g. vaultflow_backup.json)
   */
  uploadFile(data: string, filename: string): Promise<BackupMetadata>;

  /**
   * Downloads the content of a file
   * @param fileId ID of the file to download
   */
  downloadFile(fileId: string): Promise<string>;

  /**
   * Lists available backups in the app folder
   */
  listBackups(): Promise<BackupMetadata[]>;
}

export interface SyncStatus {
  state: "IDLE" | "SYNCING" | "ERROR" | "OFFLINE";
  lastSyncTime?: number;
  error?: string;
}
