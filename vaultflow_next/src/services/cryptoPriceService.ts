// Crypto Price Service for live crypto holding valuation
// Uses CoinGecko's free public API (no API key required for basic lookups),
// following the same fetch-with-cache/fallback pattern as currencyService.ts.

export interface CryptoPrices {
  // Map of CoinGecko coin id -> current EUR price
  prices: Record<string, number>;
  lastUpdated: string; // ISO timestamp of when this snapshot was fetched
}

let cachedPrices: CryptoPrices | null = null;
let cachedCoinIdsKey: string = "";
let cacheTimestamp: number = 0;
const CACHE_DURATION = 1000 * 60 * 5; // 5 minutes

const COINGECKO_SIMPLE_PRICE_URL =
  "https://api.coingecko.com/api/v3/simple/price";

/**
 * Fetch live EUR prices for the given CoinGecko coin ids.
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
    const params = new URLSearchParams({
      ids: uniqueIds.join(","),
      vs_currencies: "eur",
    });

    const response = await fetch(`${COINGECKO_SIMPLE_PRICE_URL}?${params}`);

    if (!response.ok) throw new Error("CoinGecko request failed");

    const data = await response.json();

    const prices: Record<string, number> = {};
    for (const id of uniqueIds) {
      const price = data?.[id]?.eur;
      if (typeof price === "number") {
        prices[id] = price;
      }
    }

    cachedPrices = {
      prices,
      lastUpdated: new Date().toISOString(),
    };
    cachedCoinIdsKey = key;
    cacheTimestamp = Date.now();

    return cachedPrices;
  } catch (error) {
    console.warn("Crypto price API failed:", error);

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
