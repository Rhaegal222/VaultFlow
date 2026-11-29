"use client";

import React from "react";
import { useFinance } from "../../context/FinanceContext";
import Select from "./Select";

export const CURRENCIES = [
  { code: "EUR", symbol: "€", label: "Euro" },
  { code: "USD", symbol: "$", label: "US Dollar" },
  { code: "GBP", symbol: "£", label: "British Pound" },
  { code: "CHF", symbol: "CHF", label: "Swiss Franc" },
  { code: "JPY", symbol: "¥", label: "Japanese Yen" },
];

const CurrencySelector = () => {
  const { configuration, updateConfiguration } = useFinance();

  const options = CURRENCIES.map((c) => ({
    value: c.code,
    label: `${c.symbol} ${c.code}`,
  }));

  const handleChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    updateConfiguration({ currency: e.target.value });
  };

  return (
    <Select
      value={configuration.currency || "EUR"}
      onChange={handleChange}
      options={options}
      size="sm"
      className="w-24 font-bold"
    />
  );
};

export default CurrencySelector;
