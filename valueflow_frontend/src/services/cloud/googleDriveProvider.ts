import { CloudProvider, CloudUser, BackupMetadata } from "./cloudService";
import {
  GoogleTokenClient,
  GoogleTokenResponse,
  GoogleUser,
  DriveFile,
} from "./googleTypes";

const SCOPES = "https://www.googleapis.com/auth/drive.file";
const DISCOVERY_DOC =
  "https://www.googleapis.com/discovery/v1/apis/drive/v3/rest";

export class GoogleDriveProvider implements CloudProvider {
  name = "Google Drive";
  isAuthenticated = false;
  user: CloudUser | null = null;

  private tokenClient: GoogleTokenClient | null = null;
  private gapiInited = false;
  private gisInited = false;
  private clientId: string = "";

  async initialize(clientId: string): Promise<void> {
    this.clientId = clientId;

    return new Promise((resolve, reject) => {
      // Load GIS and GAPI scripts dynamically if not present
      if (!window.gapi) {
        const script = document.createElement("script");
        script.src = "https://apis.google.com/js/api.js";
        script.onload = () => this.loadGapi(resolve);
        script.onerror = reject;
        document.body.appendChild(script);
      } else {
        this.loadGapi(resolve);
      }

      if (!window.google) {
        const script = document.createElement("script");
        script.src = "https://accounts.google.com/gsi/client";
        script.onload = () => this.loadGis(resolve);
        script.onerror = reject;
        document.body.appendChild(script);
      } else {
        this.loadGis(resolve);
      }
    });
  }

  private loadGapi(callback: () => void) {
    if (this.gapiInited) return;
    if (!window.gapi) return;

    window.gapi.load("client", async () => {
      if (!window.gapi) return;
      await window.gapi.client.init({
        discoveryDocs: [DISCOVERY_DOC],
      });
      this.gapiInited = true;
      if (this.gisInited) callback();
    });
  }

  private loadGis(callback: () => void) {
    if (this.gisInited) return;
    if (!window.google) return;

    this.tokenClient = window.google.accounts.oauth2.initTokenClient({
      client_id: this.clientId,
      scope: SCOPES,
      callback: (resp: GoogleTokenResponse) => {
        if (resp.error !== undefined) {
          throw resp;
        }
        this.isAuthenticated = true;
        // Fetch user profile after auth
        this.fetchUserProfile();
      },
      error_callback: (err: any) => {
        console.error("GIS Error", err);
      },
    });
    this.gisInited = true;
    if (this.gapiInited) callback();
  }

  async login(): Promise<void> {
    if (!this.tokenClient) throw new Error("Google Provider not initialized");
    // Trigger popup flow
    return new Promise((resolve) => {
      if (!this.tokenClient) return;

      // Override callback for this specific login call
      this.tokenClient.callback = async (resp: GoogleTokenResponse) => {
        if (resp.error) {
          console.error(resp);
          return;
        }
        this.isAuthenticated = true;
        await this.fetchUserProfile();
        resolve();
      };

      // Request access token
      this.tokenClient.requestAccessToken({ prompt: "consent" });
    });
  }

  async logout(): Promise<void> {
    if (!window.gapi) return;
    const token = window.gapi.client.getToken();
    if (token !== null && window.google) {
      window.google.accounts.oauth2.revoke(token.access_token, () => {
        if (window.gapi) window.gapi.client.setToken(null); // Use null instead of ""
        this.isAuthenticated = false;
        this.user = null;
      });
    }
  }

  private async fetchUserProfile() {
    try {
      if (!window.gapi) return;
      const response = await window.gapi.client.drive.about.get({
        fields: "user",
      });
      const driveUser = response.result.user;
      this.user = {
        name: driveUser.displayName,
        email: driveUser.emailAddress,
        photoUrl: driveUser.photoLink,
      };
    } catch (e) {
      console.warn("Failed to fetch user profile", e);
    }
  }

  async uploadFile(data: string, filename: string): Promise<BackupMetadata> {
    if (!this.isAuthenticated) await this.login();

    // 0. Ensure VaultFlow folder exists
    const folderId = await this.ensureFolder("VaultFlow");

    // 1. Check if file exists inside that folder
    const existing = await this.findFile(filename, folderId);

    // Parse metadata from content to get client timestamp
    const parsed = JSON.parse(data);
    const clientTimestamp = parsed.meta?.timestamp || Date.now();

    // If implementing folder logic, add parents: ['folderId'] here
    let response;

    if (existing) {
      // Update existing file
      // NOTE: We don't need parent ID for update, just file ID
      response = await this.uploadWithFetch(filename, data, existing.id);
    } else {
      // Create new in folder
      response = await this.uploadWithFetch(
        filename,
        data,
        undefined,
        folderId
      );
    }

    return {
      id: response.id,
      name: response.name,
      modifiedTime: response.modifiedTime,
      size: Number(response.size),
      clientTimestamp,
    };
  }

  private async uploadWithFetch(
    name: string,
    content: string,
    fileId?: string,
    parentId?: string
  ): Promise<any> {
    if (!window.gapi) throw new Error("GAPI not loaded");
    const tokenObj = window.gapi.client.getToken();
    if (!tokenObj) throw new Error("No token");

    const token = tokenObj.access_token;
    const metadata: any = {
      name,
      mimeType: "application/json",
    };

    if (parentId) {
      metadata.parents = [parentId];
    }

    const form = new FormData();
    form.append(
      "metadata",
      new Blob([JSON.stringify(metadata)], { type: "application/json" })
    );
    form.append("file", new Blob([content], { type: "application/json" }));

    const url = fileId
      ? `https://www.googleapis.com/upload/drive/v3/files/${fileId}?uploadType=multipart&fields=id,name,modifiedTime,size`
      : "https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,modifiedTime,size";

    const method = fileId ? "PATCH" : "POST";

    const res = await fetch(url, {
      method,
      headers: {
        Authorization: `Bearer ${token}`,
      },
      body: form,
    });

    if (!res.ok) {
      const errText = await res.text();
      console.error("Upload Error", errText);
      throw new Error("Upload failed: " + res.statusText);
    }
    return await res.json(); // keep loose for upload response
  }

  async downloadFile(fileId: string): Promise<string> {
    if (!this.isAuthenticated) await this.login();
    if (!window.gapi) throw new Error("GAPI not loaded");
    const response = await window.gapi.client.drive.files.get({
      fileId: fileId,
      alt: "media",
    });
    return response.body;
  }

  async listBackups(): Promise<BackupMetadata[]> {
    if (!this.isAuthenticated) await this.login();

    // 1. Find folder
    const folderId = await this.findFolder("VaultFlow");
    if (!folderId) return [];

    // 2. Search for file in folder
    // Query: name = 'vaultflow_data.json' and 'folderId' in parents and trashed = false
    const query = `name = 'vaultflow_data.json' and '${folderId}' in parents and trashed = false`;

    if (!window.gapi) throw new Error("GAPI not loaded");

    const response = await window.gapi.client.drive.files.list({
      q: query,
      fields: "files(id, name, modifiedTime, size)",
      spaces: "drive",
    });

    const files = response.result.files;
    if (!files || files.length === 0) return [];

    return files.map((f: DriveFile) => ({
      id: f.id,
      name: f.name,
      modifiedTime: f.modifiedTime
        ? new Date(f.modifiedTime).toISOString()
        : new Date().toISOString(),
      size: Number(f.size || 0),
      clientTimestamp: 0,
    }));
  }

  private async findFile(
    name: string,
    folderId: string
  ): Promise<{ id: string } | null> {
    const query = `name = '${name}' and '${folderId}' in parents and trashed = false`;
    const response = await window.gapi.client.drive.files.list({
      q: query,
      fields: "files(id)",
    });
    const files = response.result.files;
    if (files && files.length > 0) return files[0];
    return null;
  }

  private async findFolder(name: string): Promise<string | null> {
    // Search for folder with mimeType application/vnd.google-apps.folder
    const query = `name = '${name}' and mimeType = 'application/vnd.google-apps.folder' and trashed = false`;
    const response = await window.gapi.client.drive.files.list({
      q: query,
      fields: "files(id)",
    });
    const files = response.result.files;
    if (files && files.length > 0) return files[0].id;
    return null;
  }

  private async ensureFolder(name: string): Promise<string> {
    const existingId = await this.findFolder(name);
    if (existingId) return existingId;

    // Create folder
    const fileMetadata = {
      name: name,
      mimeType: "application/vnd.google-apps.folder",
    };

    const response = await window.gapi.client.drive.files.create({
      resource: fileMetadata,
      fields: "id",
    });

    if (!response.result.id) throw new Error("Failed to create folder");
    return response.result.id;
  }
}
