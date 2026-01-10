/**
 * VaultFlow Crypto Service
 *
 * Provides client-side encryption/decryption using Web Crypto API.
 * Algorithm: AES-256-GCM with PBKDF2 key derivation.
 */

const PBKDF2_ITERATIONS = 100000;
const SALT_LENGTH = 16;
const IV_LENGTH = 12;
const VAULTFLOW_MAGIC = "VAULTFLOW_ENC_V1";

export interface EncryptedVaultFile {
  magic: string;
  version: number;
  salt: string; // Base64
  iv: string; // Base64
  passwordHash: string; // Base64 (for verification)
  ciphertext: string; // Base64
}

/**
 * Derives a cryptographic key from a password using PBKDF2.
 */
async function deriveKey(
  password: string,
  salt: Uint8Array
): Promise<CryptoKey> {
  const encoder = new TextEncoder();
  const passwordBuffer = encoder.encode(password);

  const baseKey = await crypto.subtle.importKey(
    "raw",
    passwordBuffer,
    "PBKDF2",
    false,
    ["deriveKey"]
  );

  return crypto.subtle.deriveKey(
    {
      name: "PBKDF2",
      salt: salt.buffer as ArrayBuffer,
      iterations: PBKDF2_ITERATIONS,
      hash: "SHA-256",
    },
    baseKey,
    { name: "AES-GCM", length: 256 },
    false,
    ["encrypt", "decrypt"]
  );
}

/**
 * Creates a hash of the password for verification purposes.
 */
async function hashPassword(
  password: string,
  salt: Uint8Array
): Promise<string> {
  const encoder = new TextEncoder();
  const data = encoder.encode(password + arrayBufferToBase64(salt));
  const hashBuffer = await crypto.subtle.digest("SHA-256", data);
  return arrayBufferToBase64(hashBuffer);
}

/**
 * Encrypts data with a password.
 */
export async function encryptData(
  data: object,
  password: string
): Promise<string> {
  const salt = crypto.getRandomValues(new Uint8Array(SALT_LENGTH));
  const iv = crypto.getRandomValues(new Uint8Array(IV_LENGTH));

  const key = await deriveKey(password, salt);
  const passwordHash = await hashPassword(password, salt);

  const encoder = new TextEncoder();
  const plaintext = encoder.encode(JSON.stringify(data));

  const ciphertext = await crypto.subtle.encrypt(
    { name: "AES-GCM", iv: iv },
    key,
    plaintext
  );

  const encryptedFile: EncryptedVaultFile = {
    magic: VAULTFLOW_MAGIC,
    version: 1,
    salt: arrayBufferToBase64(salt),
    iv: arrayBufferToBase64(iv),
    passwordHash: passwordHash,
    ciphertext: arrayBufferToBase64(ciphertext),
  };

  return JSON.stringify(encryptedFile);
}

/**
 * Decrypts data with a password.
 * @returns Decrypted data object or null if password is incorrect.
 */
export async function decryptData(
  encryptedContent: string,
  password: string
): Promise<{ success: boolean; data?: object; error?: string }> {
  try {
    const encryptedFile: EncryptedVaultFile = JSON.parse(encryptedContent);

    if (encryptedFile.magic !== VAULTFLOW_MAGIC) {
      return { success: false, error: "INVALID_FORMAT" };
    }

    const salt = base64ToArrayBuffer(encryptedFile.salt);
    const iv = base64ToArrayBuffer(encryptedFile.iv);
    const ciphertext = base64ToArrayBuffer(encryptedFile.ciphertext);

    // Verify password hash first
    const computedHash = await hashPassword(password, new Uint8Array(salt));
    if (computedHash !== encryptedFile.passwordHash) {
      return { success: false, error: "WRONG_PASSWORD" };
    }

    const key = await deriveKey(password, new Uint8Array(salt));

    const decrypted = await crypto.subtle.decrypt(
      { name: "AES-GCM", iv: new Uint8Array(iv) },
      key,
      ciphertext
    );

    const decoder = new TextDecoder();
    const jsonString = decoder.decode(decrypted);
    const data = JSON.parse(jsonString);

    return { success: true, data };
  } catch (error) {
    console.error("Decryption failed:", error);
    return { success: false, error: "DECRYPTION_FAILED" };
  }
}

/**
 * Checks if content is an encrypted VaultFlow file.
 */
export function isEncryptedVaultFile(content: string): boolean {
  try {
    const parsed = JSON.parse(content);
    return parsed.magic === VAULTFLOW_MAGIC;
  } catch {
    return false;
  }
}

// --- Utility Functions ---

function arrayBufferToBase64(buffer: ArrayBuffer | Uint8Array): string {
  const bytes = buffer instanceof Uint8Array ? buffer : new Uint8Array(buffer);
  let binary = "";
  for (let i = 0; i < bytes.byteLength; i++) {
    binary += String.fromCharCode(bytes[i]);
  }
  return btoa(binary);
}

function base64ToArrayBuffer(base64: string): ArrayBuffer {
  const binaryString = atob(base64);
  const bytes = new Uint8Array(binaryString.length);
  for (let i = 0; i < binaryString.length; i++) {
    bytes[i] = binaryString.charCodeAt(i);
  }
  return bytes.buffer;
}
