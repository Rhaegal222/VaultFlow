// Subscription Feature Types (Protocol V7 - feature-level)

export type SubscriptionTier = "free" | "premium";
export type SubscriptionStatus = "active" | "cancelled" | "expired" | "none";

export interface SubscriptionInfo {
  tier: SubscriptionTier;
  status: SubscriptionStatus;
  expires_at: string | null;
  features: string[];
}

export interface SubscriptionPlan {
  id: string;
  name: string;
  tier: SubscriptionTier;
  price: number;
  currency: string;
  features: string[];
}
