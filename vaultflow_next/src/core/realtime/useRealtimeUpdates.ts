"use client";

import { useEffect, useCallback } from 'react';

interface RealtimeConfig {
    userId: string | number;
    onTransactionCreated?: (transaction: any) => void;
    onNotification?: (notification: { title: string; body: string }) => void;
}

/**
 * Hook for real-time updates via Laravel Echo/Reverb
 * Listens to private channels for user-specific events
 */
export function useRealtimeUpdates(config: RealtimeConfig) {
    const { userId, onTransactionCreated, onNotification } = config;

    useEffect(() => {
        // Check if Echo is available (loaded from laravel-echo)
        if (typeof window === 'undefined' || !window.Echo) {
            console.warn('Laravel Echo not initialized');
            return;
        }

        const channel = window.Echo.private(`App.Models.User.${userId}`);

        // Listen for transaction created events
        if (onTransactionCreated) {
            channel.listen('.transaction.created', (event: any) => {
                console.log('Transaction created event:', event);
                onTransactionCreated(event.transaction);
            });
        }

        // Listen for notification events
        if (onNotification) {
            channel.listen('.new.notification', (event: any) => {
                console.log('New notification event:', event);
                onNotification({ title: event.title, body: event.body });
            });
        }

        // Cleanup on unmount
        return () => {
            window.Echo.leave(`App.Models.User.${userId}`);
        };
    }, [userId, onTransactionCreated, onNotification]);
}

// Type declarations for window.Echo
declare global {
    interface Window {
        Echo: {
            private: (channel: string) => {
                listen: (event: string, callback: (data: any) => void) => void;
            };
            leave: (channel: string) => void;
        };
    }
}
