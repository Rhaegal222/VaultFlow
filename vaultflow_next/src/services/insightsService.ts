import { API_BASE_URL } from "./api/config";

export interface FinancialInsight {
  id: number;
  source_name: string;
  source_url: string;
  title: string;
  summary: string | null;
  category: "NORMATIVA" | "STRATEGIA" | "AGEVOLAZIONE" | "TASSAZIONE" | "ALTRO";
  published_at: string | null;
}

/**
 * Read-only suggestions collected by the backend's `insights:fetch` job.
 * Returns an empty list (never throws) when there's no backend configured,
 * no network, or nothing has been collected yet.
 *
 * Backed by App\Http\Controllers\Api\V1\FinancialInsightController on
 * vaultflow_backend (routes/api/v1/reference.php).
 */
export async function fetchFinancialInsights(
  category?: string
): Promise<FinancialInsight[]> {
  try {
    const query = category ? `?category=${encodeURIComponent(category)}` : "";
    const res = await fetch(`${API_BASE_URL}/insights${query}`);
    if (!res.ok) return [];

    const body = await res.json();
    const data = body?.data ?? body;
    return Array.isArray(data) ? data : [];
  } catch {
    return [];
  }
}
