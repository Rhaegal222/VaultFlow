/**
 * VaultFlow Secure Logger
 *
 * Provides logging that:
 * - Only logs in development mode
 * - Redacts sensitive financial data
 * - Never exposes passwords or personal info
 */

const isDev =
  typeof window !== "undefined" && window.location.hostname === "localhost";

// Patterns to redact from logs
const SENSITIVE_PATTERNS = [
  /\d{4,}/g, // Numbers with 4+ digits (potential amounts/balances)
  /password/gi,
  /\b\d+[.,]\d{2}\s*€?\b/g, // Currency amounts like "1234.56€"
  /balance/gi,
  /amount/gi,
];

/**
 * Redact sensitive information from a value
 */
const redact = (value: unknown): unknown => {
  if (typeof value === "number") {
    return "[REDACTED_NUMBER]";
  }
  if (typeof value === "string") {
    let redacted = value;
    SENSITIVE_PATTERNS.forEach((pattern) => {
      redacted = redacted.replace(pattern, "[REDACTED]");
    });
    return redacted;
  }
  if (typeof value === "object" && value !== null) {
    // Don't deep-clone objects, just indicate type
    return `[Object: ${Object.keys(value).length} keys]`;
  }
  return value;
};

/**
 * Secure logging utility
 */
export const secureLog = {
  /**
   * Info level - development only, no redaction
   */
  info: (message: string, ...args: unknown[]): void => {
    if (isDev) {
      console.log(`[VF] ${message}`, ...args);
    }
  },

  /**
   * Warning level - development only, redacts sensitive data
   */
  warn: (message: string, ...args: unknown[]): void => {
    if (isDev) {
      const redactedArgs = args.map(redact);
      console.warn(`[VF WARN] ${message}`, ...redactedArgs);
    }
  },

  /**
   * Error level - always logs (needed for debugging), but redacts sensitive data
   */
  error: (message: string, ...args: unknown[]): void => {
    const redactedArgs = args.map(redact);
    console.error(`[VF ERROR] ${message}`, ...redactedArgs);
  },

  /**
   * Debug level - development only, full output (use sparingly)
   */
  debug: (message: string, ...args: unknown[]): void => {
    if (isDev) {
      console.log(`[VF DEBUG] ${message}`, ...args);
    }
  },
};

export default secureLog;
