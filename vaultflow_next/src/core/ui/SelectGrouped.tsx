"use client";

import GroupedDropdown from "./GroupedDropdown";

interface SelectOption {
  value: string;
  label: string;
  disabled?: boolean;
}

interface SelectOptionGroup {
  label: string;
  options: SelectOption[];
}

interface SelectGroupedProps
  extends Omit<
    React.SelectHTMLAttributes<HTMLSelectElement>,
    "size" | "onChange"
  > {
  /** Select label */
  label?: string;
  /** Error message */
  error?: string;
  /** Option groups */
  groups: SelectOptionGroup[];
  /** Placeholder option */
  placeholder?: string;
  /** Select size */
  size?: "sm" | "md" | "lg";
  /** Full width */
  fullWidth?: boolean;
  /** On change handler (adapted for Select compatibility) */
  onChange?: (e: React.ChangeEvent<HTMLSelectElement>) => void;
}

/**
 * SelectGrouped Component
 * Wrapped GroupedDropdown for compatibility with Select interface
 */
const SelectGrouped: React.FC<SelectGroupedProps> = ({
  label,
  error,
  groups,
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

export default SelectGrouped;
