"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { Frequency } from "../../shared/types";
import Select from "./Select";

interface SelectFrequencyProps {
  value: Frequency;
  onChange: (value: Frequency) => void;
  size?: "sm" | "md" | "lg";
  focusColor?: "blue" | "purple" | "amber" | "emerald";
  className?: string;
}

// Frequency options with localization keys
const FREQUENCY_OPTIONS: { value: Frequency; labelKey: string }[] = [
  { value: "WEEKLY", labelKey: "frequency.weekly" },
  { value: "BIWEEKLY", labelKey: "frequency.biweekly" },
  { value: "MONTHLY", labelKey: "frequency.monthly" },
  { value: "QUARTERLY", labelKey: "frequency.quarterly" },
  { value: "BIANNUAL", labelKey: "frequency.biannual" },
  { value: "ANNUAL", labelKey: "frequency.annual" },
];

/**
 * SelectFrequency - Dropdown for selecting payment frequency
 * @example
 * <SelectFrequency value={frequency} onChange={setFrequency} />
 */
const SelectFrequency: React.FC<SelectFrequencyProps> = ({
  value,
  onChange,
  size = "md",
  focusColor = "blue",
  className = "",
}) => {
  const { t } = useTranslation();

  const options = FREQUENCY_OPTIONS.map((opt) => ({
    value: opt.value,
    label: t(opt.labelKey, opt.value),
  }));

  const handleChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    onChange(e.target.value as Frequency);
  };

  return (
    <Select
      value={value}
      onChange={handleChange}
      options={options}
      size={size}
      className={className}
      fullWidth
    />
  );
};

export default SelectFrequency;
