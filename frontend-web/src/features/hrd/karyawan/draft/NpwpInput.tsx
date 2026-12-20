import { useLayoutEffect, useRef } from "react";
import { formatNpwp } from "@/src/lib/format";
import { inputCls } from "./FieldDraft";

type Props = {
  /** Angka saja, tanpa titik atau strip. */
  value: string;
  /** Dipanggil dengan angka saja. */
  onChange: (digit: string) => void;
};

const hitungDigit = (teks: string) => teks.replace(/\D/g, "").length;

/**
 * Kolom NPWP: tampil berformat, nilai yang dikirim keluar angka saja, tanpa batas panjang.
 * Posisi kursor dijaga agar tidak melompat ke akhir saat mengedit di tengah angka.
 */
export default function NpwpInput({ value, onChange }: Props) {
  const ref = useRef<HTMLInputElement>(null);
  const digitSebelumKursor = useRef<number | null>(null);

  const tampil = formatNpwp(value);

  useLayoutEffect(() => {
    const el = ref.current;
    const n = digitSebelumKursor.current;

    digitSebelumKursor.current = null;

    if (!el || n === null || document.activeElement !== el) return;

    // cari posisi di teks berformat setelah n digit
    let pos = 0;
    let terlihat = 0;

    while (pos < tampil.length && terlihat < n) {
      if (/\d/.test(tampil[pos])) terlihat++;
      pos++;
    }

    el.setSelectionRange(pos, pos);
  }, [tampil]);

  return (
    <input
      ref={ref}
      className={inputCls}
      inputMode="numeric"
      autoComplete="off"
      value={tampil}
      onChange={(e) => {
        const el = e.target;

        digitSebelumKursor.current = hitungDigit(
          el.value.slice(0, el.selectionStart ?? el.value.length),
        );
        onChange(el.value.replace(/\D/g, ""));
      }}
    />
  );
}
