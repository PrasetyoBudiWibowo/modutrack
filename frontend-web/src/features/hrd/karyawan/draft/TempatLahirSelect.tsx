"use client";

import { useState } from "react";
import { inputCls } from "./FieldDraft";
import PilihSelect from "./PilihSelect";
import { useSemuaKota } from "./useSemuaKota";

type Props = {
  value: string;
  onChange: (value: string) => void;
};

export default function TempatLahirSelect({ value, onChange }: Props) {
  const { data, memuat, galat } = useSemuaKota();
  const [paksaManual, setPaksaManual] = useState(false);

  const opsi = data.map((o) => {
    const nama = o.nama.toUpperCase();
    return { value: nama, label: nama };
  });

  const bukanDaftar = value !== "" && !memuat && !opsi.some((o) => o.value === value.toUpperCase());
  const manual = paksaManual || bukanDaftar || galat;

  if (manual) {
    return (
      <div className="space-y-1">
        <input
          className={inputCls}
          value={value}
          maxLength={100}
          placeholder="Ketik kota atau negara"
          onChange={(e) => onChange(e.target.value)}
        />

        {!galat && (
          <button
            type="button"
            onClick={() => {
              setPaksaManual(false);
              onChange("");
            }}
            className="text-xs font-medium text-blue-600 transition hover:underline"
          >
            Pilih dari daftar kabupaten/kota
          </button>
        )}
      </div>
    );
  }

  return (
    <div className="space-y-1">
      <PilihSelect
        options={opsi}
        value={value.toUpperCase()}
        onChange={onChange}
        loading={memuat}
        disabled={memuat}
        placeholder={memuat ? "Memuat..." : "Pilih atau ketik kota"}
      />

      <button
        type="button"
        onClick={() => setPaksaManual(true)}
        className="text-xs font-medium text-blue-600 transition hover:underline"
      >
        Lahir di luar negeri atau tidak ada di daftar? Ketik manual
      </button>
    </div>
  );
}
