import React, { useEffect, useRef, useState } from "react";
import { Input } from "@/core/ui";
import { apiClient } from "../../../../services/api/apiClient";

interface CoinSearchResult {
  id: string;
  symbol: string;
  name: string;
}

interface CoinSearchResponse {
  data: CoinSearchResult[];
}

interface CoinIdAutocompleteProps {
  value: string;
  onChange: (coinId: string) => void;
  /** Called when the user picks a suggestion, so the caller can also fill the symbol field. */
  onSelectSymbol?: (symbol: string) => void;
  label?: string;
  placeholder?: string;
}

const DEBOUNCE_MS = 300;

/**
 * Free-text "Coin ID (CoinGecko)" input with a debounced autocomplete
 * dropdown, backed by GET /assets/crypto/search (a thin proxy over
 * CoinGecko's own /search endpoint — see AssetCryptoPriceService::searchCoins).
 * Replaces the previous plain-text input where users had to already know
 * the exact CoinGecko id (e.g. "bitcoin") to fill in.
 */
const CoinIdAutocomplete: React.FC<CoinIdAutocompleteProps> = ({
  value,
  onChange,
  onSelectSymbol,
  label = "Coin ID (CoinGecko)",
  placeholder = "es. bitcoin, ethereum, solana",
}) => {
  const [suggestions, setSuggestions] = useState<CoinSearchResult[]>([]);
  const [isOpen, setIsOpen] = useState(false);
  const [loading, setLoading] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);
  const debounceRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
        setIsOpen(false);
      }
    };
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  const handleChange = (query: string) => {
    onChange(query);

    if (debounceRef.current) clearTimeout(debounceRef.current);

    if (query.trim().length < 2) {
      setSuggestions([]);
      setIsOpen(false);
      return;
    }

    debounceRef.current = setTimeout(async () => {
      setLoading(true);
      try {
        const response = await apiClient.get<CoinSearchResponse>(
          `/assets/crypto/search?q=${encodeURIComponent(query.trim())}`
        );
        setSuggestions(response.data ?? []);
        setIsOpen(true);
      } catch {
        setSuggestions([]);
      } finally {
        setLoading(false);
      }
    }, DEBOUNCE_MS);
  };

  const handleSelect = (coin: CoinSearchResult) => {
    onChange(coin.id);
    onSelectSymbol?.(coin.symbol);
    setIsOpen(false);
    setSuggestions([]);
  };

  return (
    <div ref={containerRef} className="relative">
      <Input
        label={label}
        value={value}
        onChange={(e) => handleChange(e.target.value)}
        placeholder={placeholder}
        autoComplete="off"
        onFocus={() => {
          if (suggestions.length > 0) setIsOpen(true);
        }}
      />
      {isOpen && (loading || suggestions.length > 0) && (
        <ul className="absolute z-20 mt-1 w-full max-h-56 overflow-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-lg">
          {loading && (
            <li className="px-4 py-2 text-sm text-slate-400">Ricerca...</li>
          )}
          {!loading &&
            suggestions.map((coin) => (
              <li key={coin.id}>
                <button
                  type="button"
                  onClick={() => handleSelect(coin)}
                  className="w-full text-left px-4 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-between gap-2"
                >
                  <span className="text-slate-800 dark:text-slate-100">
                    {coin.name}{" "}
                    <span className="text-slate-400">({coin.symbol})</span>
                  </span>
                  <span className="text-xs text-slate-400">{coin.id}</span>
                </button>
              </li>
            ))}
        </ul>
      )}
    </div>
  );
};

export default CoinIdAutocomplete;
