// Currency Service for Multi-Currency Support
// Uses a free exchange rate API (with fallback to static rates)

export interface ExchangeRates {
  base: string;
  rates: Record<string, number>;
  lastUpdated: string;
}

// Fallback static rates (EUR base)
const FALLBACK_RATES: Record<string, number> = {
  EUR: 1,
  USD: 1.1,
  GBP: 0.86,
  CHF: 0.95,
  JPY: 160.5,
};

let cachedRates: ExchangeRates | null = null;
let cacheTimestamp: number = 0;
const CACHE_DURATION = 1000 * 60 * 60; // 1 hour

/**
 * Fetch live exchange rates from a free API
 * Falls back to static rates if API fails
 */
export const fetchExchangeRates = async (
  baseCurrency: string = "EUR"
): Promise<ExchangeRates> => {
  // Return cached if valid
  if (cachedRates && Date.now() - cacheTimestamp < CACHE_DURATION) {
    return cachedRates;
  }

  try {
    // Using exchangerate.host (free, no API key required for basic use)
    const response = await fetch(
      `https://api.exchangerate.host/latest?base=${baseCurrency}`
    );

    if (!response.ok) throw new Error("API request failed");

    const data = await response.json();

    cachedRates = {
      base: baseCurrency,
      rates: data.rates,
      lastUpdated: new Date().toISOString(),
    };
    cacheTimestamp = Date.now();

    return cachedRates;
  } catch (error) {
    console.warn("Exchange rate API failed, using fallback rates:", error);

    // Return fallback rates
    return {
      base: "EUR",
      rates: FALLBACK_RATES,
      lastUpdated: new Date().toISOString(),
    };
  }
};

/**
 * Convert an amount from one currency to another
 */
export const convertCurrency = async (
  amount: number,
  fromCurrency: string,
  toCurrency: string
): Promise<number> => {
  if (fromCurrency === toCurrency) return amount;

  const rates = await fetchExchangeRates("EUR");

  // Convert to EUR first, then to target
  const fromRate = rates.rates[fromCurrency] || 1;
  const toRate = rates.rates[toCurrency] || 1;

  const amountInEur = amount / fromRate;
  return amountInEur * toRate;
};

/**
 * Get supported currencies
 */
export const getSupportedCurrencies = (): {
  code: string;
  symbol: string;
  name: string;
}[] => [
  { code: "EUR", symbol: "€", name: "Euro" },
  { code: "USD", symbol: "$", name: "US Dollar" },
  { code: "GBP", symbol: "£", name: "British Pound" },
  { code: "CHF", symbol: "Fr", name: "Swiss Franc" },
  { code: "JPY", symbol: "¥", name: "Japanese Yen" },
];
