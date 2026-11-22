"use client";

import Select from "react-select";

export type Option = { value: string; label: string };

export const toOptions = (
  data: { id: string; nama: string }[] | null,
): Option[] => (data ?? []).map((o) => ({ value: o.id, label: o.nama }));

interface Props {
  id: string;
  options: Option[];
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
  disabled?: boolean;
  loading?: boolean;
  invalid?: boolean;
  clearable?: boolean;
}

export default function SearchSelect({
  id,
  options,
  value,
  onChange,
  placeholder = "-- Pilih --",
  disabled,
  loading,
  invalid,
  clearable = true,
}: Props) {
  return (
    <Select
      instanceId={id}
      options={options}
      value={options.find((o) => o.value === value) ?? null}
      onChange={(o) => onChange(o?.value ?? "")}
      placeholder={placeholder}
      isDisabled={disabled}
      isLoading={loading}
      isClearable
      noOptionsMessage={() => "Tidak ditemukan"}
      loadingMessage={() => "Memuat..."}
      menuPortalTarget={
        typeof document !== "undefined" ? document.body : undefined
      }
      styles={{
        menuPortal: (base) => ({ ...base, zIndex: 9999 }),
        control: (base) => ({
          ...base,
          minHeight: 42,
          borderRadius: 8,
          borderColor: invalid ? "#ef4444" : base.borderColor,
        }),
      }}
    />
  );
}
