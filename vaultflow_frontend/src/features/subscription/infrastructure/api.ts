// Subscription Feature API (Protocol V7 - feature-level endpoints)

export const SUBSCRIPTION_ENDPOINTS = {
  STATUS: "/subscription/status",
  PLANS: "/subscription/plans",
  SUBSCRIBE: "/subscription/subscribe",
  CANCEL: "/subscription/cancel",
} as const;
