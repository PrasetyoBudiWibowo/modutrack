"use client";

import { useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { DayPicker } from "react-day-picker";
import { id as localeId } from "react-day-picker/locale";
import { CalendarDays } from "lucide-react";
import "react-day-picker/style.css";

type Props = {
  value: string;
  onChange: (iso: string) => void;
  min?: string;
  max?: string;
  disabled?: boolean;
  invalid?: boolean;
  placeholder?: string;
  bukaDi?: string;
};

const KELAS_INPUT =
  "w-full rounded-xl border bg-white py-2 pl-3 pr-10 text-sm outline-none transition " +
  "focus:border-blue-400 focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-gray-50";

const RE_ISO = /^(\d{4})-(\d{2})-(\d{2})$/;

export const dariIso = (s: string | undefined | null): Date | null => {
  const m = s ? RE_ISO.exec(s) : null;
  if (!m) return null;

  const [t, b, h] = [Number(m[1]), Number(m[2]), Number(m[3])];
  const d = new Date(t, b - 1, h);

  return d.getFullYear() === t && d.getMonth() === b - 1 && d.getDate() === h ? d : null;
};

export const keIso = (d: Date): string =>
  `${String(d.getFullYear()).padStart(4, "0")}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(
    d.getDate(),
  ).padStart(2, "0")}`;

export const tampilTanggal = (iso: string | undefined | null): string => {
  const d = dariIso(iso);

  return d
    ? `${String(d.getDate()).padStart(2, "0")}/${String(d.getMonth() + 1).padStart(2, "0")}/${d.getFullYear()}`
    : "";
};

const bentukKetikan = (s: string): string => {
  const a = s.replace(/\D/g, "").slice(0, 8);

  if (a.length <= 2) return a;
  if (a.length <= 4) return `${a.slice(0, 2)}/${a.slice(2)}`;

  return `${a.slice(0, 2)}/${a.slice(2, 4)}/${a.slice(4)}`;
};

const dariKetikan = (s: string): Date | null => {
  const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(s);

  return m ? dariIso(`${m[3]}-${m[2]}-${m[1]}`) : null;
};

const awalHari = (d: Date) => new Date(d.getFullYear(), d.getMonth(), d.getDate());

export default function InputTanggal({
  value,
  onChange,
  min,
  max,
  disabled,
  invalid,
  placeholder = "hh/bb/tttt",
  bukaDi,
}: Props) {
  const minD = dariIso(min);
  const maxD = dariIso(max);

  const [st, setSt] = useState({ teks: tampilTanggal(value), nilai: value });
  if (st.nilai !== value) setSt({ teks: tampilTanggal(value), nilai: value });

  const [fokus, setFokus] = useState(false);
  const [buka, setBuka] = useState(false);
  const [bulan, setBulan] = useState<Date>(() => dariIso(value) ?? dariIso(bukaDi) ?? new Date());
  const [pos, setPos] = useState<{ kiri: number; atas: number } | null>(null);

  const wadah = useRef<HTMLDivElement>(null);
  const popup = useRef<HTMLDivElement>(null);

  const dalamRentang = (d: Date) =>
    (!minD || awalHari(d) >= awalHari(minD)) && (!maxD || awalHari(d) <= awalHari(maxD));

  const ketik = (mentah: string) => {
    const teks = bentukKetikan(mentah);
    const d = dariKetikan(teks);
    const iso = d && dalamRentang(d) ? keIso(d) : "";

    setSt({ teks, nilai: iso });
    if (iso !== value) onChange(iso);
    if (d && dalamRentang(d)) setBulan(d);
  };

  const pilih = (d: Date | undefined) => {
    if (!d) return;

    const iso = keIso(d);

    setSt({ teks: tampilTanggal(iso), nilai: iso });
    onChange(iso);
    setBuka(false);
  };

  const kosongkan = () => {
    setSt({ teks: "", nilai: "" });
    onChange("");
  };

  const bukaKalender = () => {
    if (disabled) return;

    setBulan(dariIso(value) ?? dariIso(bukaDi) ?? (maxD && maxD < new Date() ? maxD : new Date()));

    const r = wadah.current?.getBoundingClientRect();

    if (r) {
      const tinggi = 400;
      const lebar = 320;
      const atas =
        window.innerHeight - r.bottom < tinggi + 8 && r.top > tinggi + 8
          ? r.top - tinggi - 4
          : r.bottom + 4;

      setPos({ kiri: Math.max(8, Math.min(r.left, window.innerWidth - lebar - 8)), atas });
    }

    setBuka(true);
  };

  useEffect(() => {
    if (!buka) return;

    const klik = (e: MouseEvent) => {
      const t = e.target as Node;
      if (wadah.current?.contains(t) || popup.current?.contains(t)) return;
      setBuka(false);
    };
    const esc = (e: KeyboardEvent) => e.key === "Escape" && setBuka(false);
    const gulir = (e: Event) => {
      if (popup.current?.contains(e.target as Node)) return;
      setBuka(false);
    };

    document.addEventListener("mousedown", klik);
    document.addEventListener("keydown", esc);
    window.addEventListener("scroll", gulir, true);
    window.addEventListener("resize", gulir);

    return () => {
      document.removeEventListener("mousedown", klik);
      document.removeEventListener("keydown", esc);
      window.removeEventListener("scroll", gulir, true);
      window.removeEventListener("resize", gulir);
    };
  }, [buka]);

  const lengkap = st.teks.length === 10;
  const dEtik = dariKetikan(st.teks);
  const pesan =
    st.teks === "" || fokus
      ? ""
      : lengkap && !dEtik
        ? "Tanggal tidak ada di kalender."
        : lengkap && dEtik && !dalamRentang(dEtik)
          ? minD && awalHari(dEtik) < awalHari(minD)
            ? `Tidak boleh sebelum ${tampilTanggal(min)}.`
            : `Tidak boleh setelah ${tampilTanggal(max)}.`
          : !lengkap
            ? "Lengkapi tanggal (hh/bb/tttt)."
            : "";

  const tahunSkrg = new Date().getFullYear();
  const startMonth = minD ?? new Date(tahunSkrg - 90, 0, 1);
  const endMonth = maxD ?? new Date(tahunSkrg + 20, 11, 1);

  return (
    <div ref={wadah} className="relative">
      <input
        type="text"
        data-tanpa-kapital
        inputMode="numeric"
        autoComplete="off"
        className={`${KELAS_INPUT} ${invalid || pesan ? "border-red-400" : "border-gray-300"}`}
        placeholder={placeholder}
        value={st.teks}
        disabled={disabled}
        maxLength={10}
        onChange={(e) => ketik(e.target.value)}
        onFocus={() => setFokus(true)}
        onBlur={() => setFokus(false)}
      />

      <button
        type="button"
        aria-label="Buka kalender"
        disabled={disabled}
        onClick={() => (buka ? setBuka(false) : bukaKalender())}
        className="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg p-1 text-gray-500 transition
          hover:bg-gray-100 hover:text-gray-700 disabled:cursor-not-allowed disabled:opacity-50"
      >
        <CalendarDays className="h-4 w-4" />
      </button>

      {pesan && <span className="mt-1 block text-xs text-red-600">{pesan}</span>}

      {buka &&
        typeof document !== "undefined" &&
        createPortal(
          <div
            ref={popup}
            role="dialog"
            aria-label="Kalender"
            style={{
              position: "fixed",
              left: pos?.kiri ?? 0,
              top: pos?.atas ?? 0,
              zIndex: 9999,
            }}
            className="rounded-2xl border border-gray-200 bg-white p-3 shadow-xl"
          >
            <DayPicker
              mode="single"
              locale={localeId}
              captionLayout="dropdown"
              startMonth={startMonth}
              endMonth={endMonth}
              month={bulan}
              onMonthChange={setBulan}
              selected={dariIso(value) ?? undefined}
              onSelect={pilih}
              disabled={[...(minD ? [{ before: minD }] : []), ...(maxD ? [{ after: maxD }] : [])]}
              weekStartsOn={1}
            />

            <div
              className="mt-1 flex items-center justify-between border-t border-gray-100 pt-2
                text-xs"
            >
              <button
                type="button"
                onClick={kosongkan}
                className="font-medium text-gray-500 transition hover:text-red-600"
              >
                Hapus
              </button>

              <button
                type="button"
                disabled={!dalamRentang(new Date())}
                onClick={() => pilih(new Date())}
                className="font-medium text-blue-600 transition hover:underline
                  disabled:cursor-not-allowed disabled:text-gray-300 disabled:no-underline"
              >
                Hari ini
              </button>
            </div>
          </div>,
          document.body,
        )}
    </div>
  );
}
