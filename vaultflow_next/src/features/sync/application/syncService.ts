import { apiClient } from "../../../services/api";
import { SYNC_ENDPOINTS } from "../infrastructure/api";
import { SyncPayload, SyncResult } from "../domain/types";

class SyncService {
  private isOnline: boolean =
    typeof navigator !== "undefined" ? navigator.onLine : false;
  private syncQueue: SyncPayload[] = [];

  constructor() {
    // Next.js: this module can be evaluated during server rendering, where
    // there is no window/localStorage. Browser wiring only runs client-side.
    if (typeof window === "undefined") return;
    window.addEventListener("online", () => this.handleOnline());
    window.addEventListener("offline", () => this.handleOffline());
    this.loadQueueFromStorage();
  }

  private handleOnline(): void {
    this.isOnline = true;
    this.processQueue();
  }

  private handleOffline(): void {
    this.isOnline = false;
  }

  async push(data: Record<string, unknown>): Promise<SyncResult | null> {
    const payload: SyncPayload = {
      timestamp: new Date().toISOString(),
      data,
      checksum: this.generateChecksum(data),
    };

    if (!this.isOnline) {
      this.syncQueue.push(payload);
      this.saveQueueToStorage();
      return null;
    }

    return apiClient.post<SyncResult>(SYNC_ENDPOINTS.PUSH, payload);
  }

  async pull(): Promise<SyncPayload | null> {
    if (!this.isOnline) return null;
    return apiClient.get<SyncPayload>(SYNC_ENDPOINTS.PULL);
  }

  private async processQueue(): Promise<void> {
    while (this.syncQueue.length > 0) {
      const payload = this.syncQueue.shift();
      if (payload) {
        try {
          await apiClient.post(SYNC_ENDPOINTS.PUSH, payload);
        } catch {
          this.syncQueue.unshift(payload);
          break;
        }
      }
    }
    this.saveQueueToStorage();
  }

  private generateChecksum(data: Record<string, unknown>): string {
    return btoa(JSON.stringify(data)).slice(0, 16);
  }

  private saveQueueToStorage(): void {
    localStorage.setItem("sync_queue", JSON.stringify(this.syncQueue));
  }

  private loadQueueFromStorage(): void {
    const stored = localStorage.getItem("sync_queue");
    if (stored) {
      this.syncQueue = JSON.parse(stored);
    }
  }
}

export const syncService = new SyncService();
export default syncService;
