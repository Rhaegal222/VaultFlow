"use client";

import React from "react";
import GroupedDropdown from "./GroupedDropdown";

interface SelectOption {
  value: string;
  label: string;
  disabled?: boolean;
}

interface SelectProps
  extends Omit<
    React.SelectHTMLAttributes<HTMLSelectElement>,
    "size" | "onChange"
  > {
  /** On change handler */
  onChange?: (e: React.ChangeEvent<HTMLSelectElement>) => void;
  /** Select label */
  label?: string;
  /** Error message */
  error?: string;
  /** Options */
  options: SelectOption[];
  /** Placeholder option */
  placeholder?: string;
  /** Select size */
  size?: "sm" | "md" | "lg";
  /** Full width */
  fullWidth?: boolean;
}

/**
 * Unified Select Component
 * Dropdown with consistent styling
 */
const Select: React.FC<SelectProps> = ({
  label,
  error,
  options,
  placeholder,
  size = "md",
  fullWidth = true,
  className = "",
  onChange,
  value,
  disabled,
  ...props
}) => {
  const handleChange = (newValue: string) => {
    if (onChange) {
      // Create a synthetic event to maintain backward compatibility
      const syntheticEvent = {
        target: {
          value: newValue,
          name: props.name,
          id: props.id,
        },
        currentTarget: {
          value: newValue,
          name: props.name,
          id: props.id,
        },
        bubbles: true,
        cancelable: true,
        defaultPrevented: false,
        eventPhase: 3,
        isTrusted: true,
        preventDefault: () => {},
        stopPropagation: () => {},
        persist: () => {},
        timeStamp: Date.now(),
        type: "change",
        nativeEvent: new Event("change"),
      } as unknown as React.ChangeEvent<HTMLSelectElement>;

      onChange(syntheticEvent);
    }
  };

  // Maps flat options to a single unnamed group for GroupedDropdown compatibility
  const groups = [
    {
      label: "", // Empty label for flat list
      options: options,
    },
  ];

  return (
    <div className={fullWidth ? "w-full" : ""}>
      <GroupedDropdown
        label={label}
        value={value as string}
        onChange={handleChange}
        groups={groups}
        placeholder={placeholder}
        disabled={disabled}
        className={className}
        width={fullWidth ? "w-full" : undefined}
        size={size}
      />
      {error && <p className="text-xs text-rose-500 mt-1 ml-1">{error}</p>}
    </div>
  );
};

export default Select;
