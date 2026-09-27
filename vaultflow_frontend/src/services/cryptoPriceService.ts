// Crypto Price Service for live crypto holding valuation.
// Backed by the backend's GET /assets/crypto/holdings endpoint (see
// AssetCryptoPriceService/AssetService::getCryptoHoldings), which fetches
// and server-side-caches CoinGecko EUR spot prices. The frontend no longer
// calls CoinGecko directly, so there's a single rate-limited caller and a
// single cache to reason about.
import { apiClient } from "./api/apiClient";

export interface CryptoPrices {
  // Map of CoinGecko coin id -> current EUR price
  prices: Record<string, number>;
  lastUpdated: string; // ISO timestamp of when this snapshot was fetched
}

interface CryptoHoldingDto {
  coin_id: string | null;
  current_unit_price: number | null;
  price_updated_at: string | null;
  price_stale: boolean;
}

interface CryptoHoldingsResponse {
  data: CryptoHoldingDto[];
}

let cachedPrices: CryptoPrices | null = null;
let cachedCoinIdsKey: string = "";
let cacheTimestamp: number = 0;
const CACHE_DURATION = 1000 * 60 * 5; // 5 minutes

/**
 * Fetch live EUR prices for the given CoinGecko coin ids, via the backend's
 * crypto holdings endpoint (which already knows the user's coin ids from
 * their assets, but we still key/cache by the requested id set client-side
 * so callers with a partial asset list don't force a wider fetch).
 *
 * Returns the last successfully cached snapshot (if any, and still within
 * CACHE_DURATION) rather than re-fetching on every call.
 *
 * Never throws: on failure it returns whatever was last cached (possibly
 * an empty snapshot), so callers can treat "no price" as "unknown" and
 * show staleness rather than crashing the UI.
 */
export const fetchCryptoPrices = async (
  coinIds: string[]
): Promise<CryptoPrices> => {
  const uniqueIds = Array.from(new Set(coinIds.filter(Boolean))).sort();
  const key = uniqueIds.join(",");

  if (uniqueIds.length === 0) {
    return { prices: {}, lastUpdated: new Date().toISOString() };
  }

  // Return cached if valid and covers the same set of coins
  if (
    cachedPrices &&
    cachedCoinIdsKey === key &&
    Date.now() - cacheTimestamp < CACHE_DURATION
  ) {
    return cachedPrices;
  }

  try {
    const response = await apiClient.get<CryptoHoldingsResponse>(
      "/assets/crypto/holdings"
    );

    const prices: Record<string, number> = {};
    let lastUpdated = new Date().toISOString();

    for (const holding of response.data ?? []) {
      if (
        holding.coin_id &&
        typeof holding.current_unit_price === "number"
      ) {
        prices[holding.coin_id] = holding.current_unit_price;
      }
      if (holding.price_updated_at) {
        lastUpdated = holding.price_updated_at;
      }
    }

    cachedPrices = { prices, lastUpdated };
    cachedCoinIdsKey = key;
    cacheTimestamp = Date.now();

    return cachedPrices;
  } catch (error) {
    console.warn("Crypto holdings API failed:", error);

    // Return whatever we had cached before (stale but better than nothing),
    // or an empty snapshot if we never fetched successfully.
    return (
      cachedPrices ?? { prices: {}, lastUpdated: new Date().toISOString() }
    );
  }
};

/**
 * Minutes elapsed since a given ISO timestamp, for "updated Xm ago" labels.
 */
export const minutesSince = (isoTimestamp: string): number => {
  const diffMs = Date.now() - new Date(isoTimestamp).getTime();
  return Math.max(0, Math.floor(diffMs / 60000));
};
