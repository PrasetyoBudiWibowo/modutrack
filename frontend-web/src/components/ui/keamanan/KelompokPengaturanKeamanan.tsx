"use client";

import { ReactNode } from "react";
import type { PengaturanKeamananItem } from "@/service/keamanan/kelolaPengaturanKeamananService";
import { formatRibuan } from "@/src/lib/formatAngka";

interface Props {
  judul: string;
  deskripsi: string;
  icon: ReactNode;
  items: PengaturanKeamananItem[];
  nilai: Record<string, string>;
  awal: Record<string, string>;
  errors: Record<string, string>;
  disabled?: boolean;
  onChange: (kunci: string, value: string) => void;
  footer?: ReactNode;
}

export default function KelompokPengaturanKeamanan({
  judul,
  deskripsi,
  icon,
  items,
  nilai,
  awal,
  errors,
  disabled,
  onChange,
  footer,
}: Props) {
  return (
    <section className="rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div className="flex items-start gap-3 border-b border-gray-100 px-5 py-4">
        <div className="mt-0.5 rounded-lg bg-blue-50 p-2 text-blue-600">
          {icon}
        </div>
        <div>
          <h2 className="text-base font-semibold text-gray-800">{judul}</h2>
          <p className="text-sm text-gray-500">{deskripsi}</p>
        </div>
      </div>

      <div className="divide-y divide-gray-100">
        {items.map((item) => {
          const berubah = nilai[item.kunci] !== awal[item.kunci];
          const error = errors[item.kunci];

          return (
            <div
              key={item.kunci}
              className="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-start md:justify-between">
              <div className="md:max-w-xl">
                <p className="flex items-center gap-2 text-sm font-medium text-gray-800">
                  {item.judul}
                  {berubah && (
                    <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">
                      Diubah
                    </span>
                  )}
                </p>
                {item.keterangan && (
                  <p className="mt-0.5 text-xs text-gray-500">
                    {item.keterangan}
                  </p>
                )}
              </div>

              <div className="md:w-56 md:flex-shrink-0">
                {item.tipe === "ANGKA" ? (
                  <div>
                    <input
                      type="text"
                      inputMode="numeric"
                      value={formatRibuan(nilai[item.kunci] ?? "")}
                      disabled={disabled}
                      onChange={(e) =>
                        onChange(
                          item.kunci,
                          e.target.value
                            .replace(/\D/g, "")
                            .replace(/^0+(?=\d)/, "")
                            .slice(0, 9),
                        )
                      }
                      className={`w-full rounded-lg border px-3 py-2 text-sm transition focus:outline-none focus:ring-2 focus:ring-blue-400 disabled:bg-gray-50 ${
                        error ? "border-red-500" : "border-gray-300"
                      }`}
                    />
                    {(item.nilai_min !== null || item.nilai_maks !== null) && (
                      <p className="mt-1 text-xs text-gray-400">
                        Rentang {formatRibuan(item.nilai_min ?? 0)} -{" "}
                        {item.nilai_maks !== null
                          ? formatRibuan(item.nilai_maks)
                          : "∞"}
                      </p>
                    )}
                  </div>
                ) : (
                  <div className="grid grid-cols-2 gap-2">
                    {(["YA", "TIDAK"] as const).map((pilihan) => (
                      <button
                        key={pilihan}
                        type="button"
                        disabled={disabled}
                        onClick={() => onChange(item.kunci, pilihan)}
                        className={`rounded-lg border px-3 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 ${
                          nilai[item.kunci] === pilihan
                            ? "border-blue-500 bg-blue-50 text-blue-700"
                            : "border-gray-300 text-gray-600 hover:bg-gray-50"
                        }`}>
                        {pilihan === "YA" ? "Ya" : "Tidak"}
                      </button>
                    ))}
                  </div>
                )}

                {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
              </div>
            </div>
          );
        })}
      </div>

      {footer && (
        <div className="border-t border-gray-100 bg-gray-50 px-5 py-4">
          {footer}
        </div>
      )}
    </section>
  );
}
