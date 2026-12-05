"use client";

import { useState, useEffect, useCallback } from 'react';
import { AuthUser, AuthSession } from '../domain/types';

const STORAGE_KEY = 'vaultflow_auth_session';

// Mock User for Demo
const MOCK_USER: AuthUser = {
    id: 'u_123456',
    email: 'demo@vaultflow.app',
    name: 'Demo User',
    subscriptionTier: 'PRO',
    twoFactorEnabled: false,
    createdAt: new Date().toISOString(),
};

export const useAuth = () => {
    const [user, setUser] = useState<AuthUser | null>(null);
    const [isAuthenticated, setIsAuthenticated] = useState(false);
    const [isLoading, setIsLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    // Load session on mount
    useEffect(() => {
        const loadSession = () => {
            try {
                const stored = localStorage.getItem(STORAGE_KEY);
                if (stored) {
                    const session: AuthSession = JSON.parse(stored);
                    // Check expiry (mock: valid for 24h)
                    if (new Date(session.expiresAt) > new Date()) {
                        setUser(session.user);
                        setIsAuthenticated(true);
                    } else {
                        localStorage.removeItem(STORAGE_KEY);
                    }
                }
            } catch (e) {
                console.error('Failed to load auth session', e);
            } finally {
                setIsLoading(false);
            }
        };

        loadSession();
    }, []);

    const login = useCallback(async (email: string, password: string): Promise<boolean> => {
        setIsLoading(true);
        setError(null);

        // Simulate API call
        return new Promise((resolve) => {
            setTimeout(() => {
                if (password === 'password') { // Mock password
                    // Check for 2FA requirement (mock: email ending in .secure or random chance)
                    const requires2FA = email.includes('.secure') || Math.random() > 0.5;

                    if (requires2FA) {
                        const session: AuthSession = {
                            token: 'temp_token_' + Date.now(),
                            user: { ...MOCK_USER, email, twoFactorEnabled: true },
                            expiresAt: new Date(Date.now() + 300000).toISOString(), // 5 min
                            status: '2fa_required'
                        };
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
                        setUser(session.user);
                        setIsAuthenticated(false); // Not yet fully authenticated
                        resolve(true); // Return true to indicate step success (redirect to 2FA)
                    } else {
                        const session: AuthSession = {
                            token: 'mock_jwt_token_' + Date.now(),
                            user: { ...MOCK_USER, email, twoFactorEnabled: false },
                            expiresAt: new Date(Date.now() + 86400000).toISOString(),
                            status: 'authenticated'
                        };
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
                        setUser(session.user);
                        setIsAuthenticated(true);
                        resolve(true);
                    }
                } else {
                    setError('Invalid credentials (try "password")');
                    resolve(false);
                }
                setIsLoading(false);
            }, 1000);
        });
    }, []);

    const verify2FA = useCallback(async (code: string): Promise<boolean> => {
        setIsLoading(true);
        setError(null);

        return new Promise((resolve) => {
            setTimeout(() => {
                if (code === '123456') {
                    const stored = localStorage.getItem(STORAGE_KEY);
                    if (stored) {
                        const currentSession: AuthSession = JSON.parse(stored);
                        const newSession: AuthSession = {
                            ...currentSession,
                            token: 'mock_jwt_token_verified_' + Date.now(),
                            status: 'authenticated',
                            expiresAt: new Date(Date.now() + 86400000).toISOString(),
                        };
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(newSession));
                        setUser(newSession.user);
                        setIsAuthenticated(true);
                        resolve(true);
                    } else {
                        setError('Session expired');
                        resolve(false);
                    }
                } else {
                    setError('Invalid code (try 123456)');
                    resolve(false);
                }
                setIsLoading(false);
            }, 1000);
        });
    }, []);

    const resetPassword = useCallback(async (email: string): Promise<boolean> => {
        setIsLoading(true);
        setError(null);

        return new Promise((resolve) => {
            setTimeout(() => {
                // Mock success (always true for security/demo)
                console.log(`Password reset email sent to ${email}`);
                resolve(true);
                setIsLoading(false);
            }, 1500);
        });
    }, []);

    const register = useCallback(async (email: string, password: string): Promise<boolean> => {
        setIsLoading(true);
        setError(null);

        // Simulate API call
        return new Promise((resolve) => {
            setTimeout(() => {
                const session: AuthSession = {
                    token: 'mock_jwt_token_' + Date.now(),
                    user: {
                        id: 'u_' + Date.now(),
                        email,
                        subscriptionTier: 'FREE',
                        twoFactorEnabled: false,
                        createdAt: new Date().toISOString()
                    },
                    expiresAt: new Date(Date.now() + 86400000).toISOString(),
                    status: 'authenticated'
                };

                localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
                setUser(session.user);
                setIsAuthenticated(true);
                resolve(true);
                setIsLoading(false);
            }, 1500);
        });
    }, []);

    const logout = useCallback(() => {
        localStorage.removeItem(STORAGE_KEY);
        setUser(null);
        setIsAuthenticated(false);
    }, []);

    return {
        user,
        isAuthenticated,
        isLoading,
        error,
        login,
        register,
        verify2FA,
        resetPassword,
        logout
    };
};
