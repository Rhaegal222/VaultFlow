/**
 * VaultFlow Sanitization Utility
 *
 * Provides input sanitization to prevent XSS attacks.
 * Uses DOMPurify for robust HTML sanitization.
 */

import DOMPurify from "dompurify";

/**
 * Sanitize plain text input (names, labels, etc.)
 * Strips ALL HTML tags - for fields that should never contain HTML.
 */
export const sanitizeText = (input: string): string => {
  if (!input || typeof input !== "string") return "";
  // Strip all HTML tags and return plain text
  return DOMPurify.sanitize(input, { ALLOWED_TAGS: [] }).trim();
};

/**
 * Sanitize text allowing basic formatting (for notes/descriptions)
 * Allows: bold, italic, underline, line breaks
 */
export const sanitizeNotes = (input: string): string => {
  if (!input || typeof input !== "string") return "";
  return DOMPurify.sanitize(input, {
    ALLOWED_TAGS: ["b", "i", "u", "br", "p", "strong", "em"],
    ALLOWED_ATTR: [],
  }).trim();
};

/**
 * Sanitize a number input - ensures it's a valid finite number
 */
export const sanitizeNumber = (
  input: unknown,
  fallback: number = 0
): number => {
  if (typeof input === "number" && Number.isFinite(input)) {
    return input;
  }
  if (typeof input === "string") {
    const parsed = parseFloat(input.replace(",", "."));
    if (Number.isFinite(parsed)) return parsed;
  }
  return fallback;
};

/**
 * Sanitize an ID - ensures it's a valid alphanumeric/UUID string
 */
export const sanitizeId = (input: string): string => {
  if (!input || typeof input !== "string") return "";
  // Allow only alphanumeric, hyphens, underscores (safe for IDs)
  return input.replace(/[^a-zA-Z0-9\-_]/g, "").substring(0, 64);
};

/**
 * Check if a string contains potential XSS patterns
 * Useful for validation warnings
 */
export const containsXSSPatterns = (input: string): boolean => {
  if (!input) return false;
  const xssPatterns = [
    /<script/i,
    /javascript:/i,
    /on\w+\s*=/i, // onclick=, onerror=, etc.
    /<iframe/i,
    /<object/i,
    /<embed/i,
    /data:/i,
  ];
  return xssPatterns.some((pattern) => pattern.test(input));
};
