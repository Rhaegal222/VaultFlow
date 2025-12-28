export interface GoogleTokenResponse {
  access_token: string;
  expires_in: number;
  scope: string;
  token_type: string;
  error?: any;
}

export interface GoogleTokenClient {
  requestAccessToken: (options: { prompt: string }) => void;
  callback: (response: GoogleTokenResponse) => void;
}

export interface GoogleUser {
  displayName: string;
  emailAddress: string;
  photoLink: string;
}

export interface DriveFile {
  id: string;
  name: string;
  modifiedTime?: string;
  size?: string;
}

export interface DriveListResponse {
  files: DriveFile[];
}

declare global {
  interface Window {
    google?: {
      accounts: {
        oauth2: {
          initTokenClient: (config: {
            client_id: string;
            scope: string;
            callback: (response: GoogleTokenResponse) => void;
            error_callback?: (error: any) => void;
          }) => GoogleTokenClient;
          revoke: (token: string, callback: () => void) => void;
        };
      };
    };
    gapi?: {
      load: (lib: string, callback: () => void) => void;
      client: {
        init: (config: { discoveryDocs: string[] }) => Promise<void>;
        getToken: () => GoogleTokenResponse | null;
        setToken: (token: string | null) => void;
        drive: {
          about: {
            get: (params: {
              fields: string;
            }) => Promise<{ result: { user: GoogleUser } }>;
          };
          files: {
            get: (params: {
              fileId: string;
              alt?: string;
            }) => Promise<{ body: string }>;
            list: (params: {
              q: string;
              fields: string;
              spaces?: string;
            }) => Promise<{ result: { files: DriveFile[] } }>;
            create: (params: {
              resource: any;
              fields?: string;
            }) => Promise<{ result: { id: string } }>;
          };
        };
      };
    };
  }
}
