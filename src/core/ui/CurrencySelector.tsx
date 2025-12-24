import React from "react";
import { useFinance } from "../../context/FinanceContext";

export const CURRENCIES = [
  { code: "EUR", symbol: "€", label: "Euro" },
  { code: "USD", symbol: "$", label: "US Dollar" },
  { code: "GBP", symbol: "£", label: "British Pound" },
  { code: "CHF", symbol: "CHF", label: "Swiss Franc" },
  { code: "JPY", symbol: "¥", label: "Japanese Yen" },
];

const CurrencySelector = () => {
  const { configuration, updateConfiguration } = useFinance();

  const handleChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    updateConfiguration({ currency: e.target.value });
  };

  return (
    <select
      value={configuration.currency || "EUR"}
      onChange={handleChange}
      className="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-1 text-sm font-bold text-slate-700 dark:text-slate-200 outline-none focus:border-blue-500"
    >
      {CURRENCIES.map((c) => (
        <option key={c.code} value={c.code}>
          {c.symbol} {c.code}
        </option>
      ))}
    </select>
  );
};

export default CurrencySelector;
