import { useEffect, useState } from "react";
import { AssetAccount } from "../domain/types";
import { fetchCryptoPrices, minutesSince } from "../../../services/cryptoPriceService";

interface UseCryptoPricesResult {
  // CoinGecko coin id -> current EUR unit price (undefined until loaded/known)
  prices: Record<string, number>;
  lastUpdated: string | null;
  minutesAgo: number | null;
  loading: boolean;
}

/**
 * Fetches live EUR prices for every CRYPTO asset with a cryptoConfig.coinId
 * among the given assets. Backed by cryptoPriceService (CoinGecko, cached
 * client-side for a few minutes) so re-renders don't refetch constantly.
 *
 * Exposes `minutesAgo` so the UI can show an explicit "prices updated Xm
 * ago" indicator instead of silently showing a stale value, per this app's
 * long-standing stale-FX-rate problem.
 */
export const useCryptoPrices = (
  assets: AssetAccount[]
): UseCryptoPricesResult => {
  const coinIds = assets
    .filter((a) => a.cryptoConfig?.coinId)
    .map((a) => a.cryptoConfig!.coinId);
  const coinIdsKey = Array.from(new Set(coinIds)).sort().join(",");

  const [prices, setPrices] = useState<Record<string, number>>({});
  const [lastUpdated, setLastUpdated] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (!coinIdsKey) return;

    let cancelled = false;
    setLoading(true);

    fetchCryptoPrices(coinIdsKey.split(",")).then((result) => {
      if (cancelled) return;
      setPrices(result.prices);
      setLastUpdated(result.lastUpdated);
      setLoading(false);
    });

    return () => {
      cancelled = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [coinIdsKey]);

  return {
    prices,
    lastUpdated,
    minutesAgo: lastUpdated ? minutesSince(lastUpdated) : null,
    loading,
  };
};
