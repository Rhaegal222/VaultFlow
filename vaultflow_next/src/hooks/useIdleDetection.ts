"use client";

/**
 * useIdleDetection Hook
 *
 * Detects user inactivity and triggers a callback after a specified timeout.
 * Used for session timeout / auto-lock functionality.
 */

import { useEffect, useRef, useCallback } from "react";

interface UseIdleDetectionOptions {
  /** Timeout in milliseconds (default: 15 minutes) */
  timeoutMs?: number;
  /** Callback when user becomes idle */
  onIdle: () => void;
  /** Callback when user becomes active again (optional) */
  onActive?: () => void;
  /** Whether the detection is enabled */
  enabled?: boolean;
}

const DEFAULT_TIMEOUT = 15 * 60 * 1000; // 15 minutes

const ACTIVITY_EVENTS = [
  "mousedown",
  "mousemove",
  "keydown",
  "scroll",
  "touchstart",
  "click",
  "wheel",
];

export const useIdleDetection = ({
  timeoutMs = DEFAULT_TIMEOUT,
  onIdle,
  onActive,
  enabled = true,
}: UseIdleDetectionOptions): void => {
  const timeoutRef = useRef<number | null>(null);
  const isIdleRef = useRef(false);

  const resetTimer = useCallback(() => {
    // Clear existing timeout
    if (timeoutRef.current !== null) {
      window.clearTimeout(timeoutRef.current);
    }

    // If was idle, trigger onActive callback
    if (isIdleRef.current && onActive) {
      isIdleRef.current = false;
      onActive();
    }

    // Set new timeout
    if (enabled) {
      timeoutRef.current = window.setTimeout(() => {
        isIdleRef.current = true;
        onIdle();
      }, timeoutMs);
    }
  }, [timeoutMs, onIdle, onActive, enabled]);

  useEffect(() => {
    if (!enabled) {
      // Clear timeout when disabled
      if (timeoutRef.current !== null) {
        window.clearTimeout(timeoutRef.current);
        timeoutRef.current = null;
      }
      return;
    }

    // Initial timer
    resetTimer();

    // Add event listeners for activity
    ACTIVITY_EVENTS.forEach((event) => {
      window.addEventListener(event, resetTimer, { passive: true });
    });

    // Cleanup
    return () => {
      if (timeoutRef.current !== null) {
        window.clearTimeout(timeoutRef.current);
      }
      ACTIVITY_EVENTS.forEach((event) => {
        window.removeEventListener(event, resetTimer);
      });
    };
  }, [resetTimer, enabled]);
};

export default useIdleDetection;
