import { apiClient } from "../../../services/api";
import { SUBSCRIPTION_ENDPOINTS } from "../infrastructure/api";
import { SubscriptionInfo, SubscriptionTier } from "../domain/types";

class SubscriptionService {
  private cachedInfo: SubscriptionInfo | null = null;

  async getStatus(): Promise<SubscriptionInfo> {
    if (!apiClient.isAuthenticated()) {
      return this.getFreeSubscription();
    }

    try {
      const response = await apiClient.get<{ data: SubscriptionInfo }>(
        SUBSCRIPTION_ENDPOINTS.STATUS
      );
      this.cachedInfo = response.data;
      return response.data;
    } catch {
      return this.getFreeSubscription();
    }
  }

  private getFreeSubscription(): SubscriptionInfo {
    return {
      tier: "free",
      status: "none",
      expires_at: null,
      features: ["local_storage", "import_export", "all_core_features"],
    };
  }

  isPremium(): boolean {
    return (
      this.cachedInfo?.tier === "premium" &&
      this.cachedInfo?.status === "active"
    );
  }

  hasFeature(feature: string): boolean {
    return this.cachedInfo?.features.includes(feature) ?? false;
  }

  async subscribe(tier: SubscriptionTier): Promise<boolean> {
    try {
      await apiClient.post(SUBSCRIPTION_ENDPOINTS.SUBSCRIBE, { tier });
      await this.getStatus();
      return true;
    } catch {
      return false;
    }
  }

  async cancel(): Promise<boolean> {
    try {
      await apiClient.post(SUBSCRIPTION_ENDPOINTS.CANCEL);
      await this.getStatus();
      return true;
    } catch {
      return false;
    }
  }
}

export const subscriptionService = new SubscriptionService();
export default subscriptionService;
