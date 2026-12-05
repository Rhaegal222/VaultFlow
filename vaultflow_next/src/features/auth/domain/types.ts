export type SubscriptionTier = 'FREE' | 'PRO' | 'PLUS_AI';

export interface AuthUser {
    id: string;
    email: string;
    name?: string;
    subscriptionTier: SubscriptionTier;
    twoFactorEnabled: boolean;
    createdAt: string;
}

export interface AuthSession {
    token: string;
    user: AuthUser;
    expiresAt: string;
    status: 'guest' | '2fa_required' | 'authenticated';
}

export interface AuthState {
    user: AuthUser | null;
    isAuthenticated: boolean;
    isLoading: boolean;
    error: string | null;
}
