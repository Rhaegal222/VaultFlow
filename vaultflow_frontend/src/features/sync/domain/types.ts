// Sync Feature Types (Protocol V7 - feature-level)

export interface SyncPayload {
  timestamp: string;
  data: Record<string, unknown>;
  checksum: string;
}

export interface SyncResult {
  success: boolean;
  conflicts?: SyncConflict[];
  server_timestamp: string;
}

export interface SyncConflict {
  key: string;
  local_value: unknown;
  server_value: unknown;
  resolved_by: "local" | "server";
}
