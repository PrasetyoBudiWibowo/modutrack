"use client";

import type { ReactNode } from "react";
import { LoaderCircle } from "lucide-react";
import type { StatusKerja } from "@/service/hrd/karyawanService";
import type { StatusTampil, YaTidak } from "@/service/hrd/karyawanDetailService";

export const STATUS_KERJA: Record<StatusKerja, { label: string; cls: string }> = {
  AKTIF: { label: "Aktif", cls: "bg-green-100 text-green-700" },
  CUTI_PANJANG: { label: "Cuti panjang", cls: "bg-amber-100 text-amber-700" },
  SKORSING: { label: "Skorsing", cls: "bg-orange-100 text-orange-700" },
  KELUAR: { label: "Keluar", cls: "bg-red-100 text-red-700" },
};

const STATUS_PERIODE: Record<StatusTampil, { label: string; cls: string }> = {
  BERJALAN: { label: "Berjalan", cls: "bg-green-100 text-green-700" },
  AKAN_DATANG: { label: "Akan datang", cls: "bg-blue-100 text-blue-700" },
  BERAKHIR: { label: "Berakhir", cls: "bg-gray-100 text-gray-600" },
  DIBATALKAN: { label: "Dibatalkan", cls: "bg-red-100 text-red-700" },
};

export function BadgePeriode({ status }: { status: StatusTampil }) {
  const s = STATUS_PERIODE[status];

  return <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${s.cls}`}>{s.label}</span>;
}

export function BadgeKecil({
  children,
  cls = "bg-gray-100 text-gray-600",
}: {
  children: ReactNode;
  cls?: string;
}) {
  return <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${cls}`}>{children}</span>;
}

export const labelYaTidak = (v: YaTidak | null | undefined) =>
  v === "YA" ? "Ya" : v === "TIDAK" ? "Tidak" : "-";

export const kapital = (teks: string | null | undefined): string => {
  if (!teks) return "-";
  const t = teks.replace(/_/g, " ").toLowerCase();
  return t.charAt(0).toUpperCase() + t.slice(1);
};

export function PanelMemuat() {
  return (
    <div className="flex items-center justify-center gap-2 py-16 text-gray-500">
      <LoaderCircle size={18} className="animate-spin" />
      <span className="text-sm">Memuat data...</span>
    </div>
  );
}

export function PanelGalat({ pesan, onUlang }: { pesan: string; onUlang: () => void }) {
  return (
    <div className="rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
      <p className="text-sm text-red-700">{pesan}</p>
      <button
        type="button"
        onClick={onUlang}
        className="mt-3 rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white transition
          hover:bg-red-700"
      >
        Coba lagi
      </button>
    </div>
  );
}

export function Kosong({ teks }: { teks: string }) {
  return <p className="py-6 text-center text-sm text-gray-400">{teks}</p>;
}

export function Kartu({
  judul,
  aksi,
  children,
}: {
  judul: string;
  aksi?: ReactNode;
  children: ReactNode;
}) {
  return (
    <section className="rounded-2xl border border-gray-200 bg-white shadow-sm">
      <header className="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-3">
        <h2 className="text-sm font-semibold text-gray-700">{judul}</h2>
        {aksi}
      </header>
      <div className="p-5">{children}</div>
    </section>
  );
}

export function Medan({ label, children }: { label: string; children: ReactNode }) {
  const kosong = children === null || children === undefined || children === "";

  return (
    <div>
      <dt className="text-xs text-gray-500">{label}</dt>
      <dd className="mt-0.5 text-sm break-words text-gray-800">
        {kosong ? <span className="text-gray-400">-</span> : children}
      </dd>
    </div>
  );
}

export function GridMedan({ children }: { children: ReactNode }) {
  return (
    <dl className="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">{children}</dl>
  );
}

export const thTabel = "bg-gray-50 px-4 py-2.5 text-left text-xs font-semibold text-gray-500";
export const tdTabel = "border-t border-gray-100 px-4 py-2.5 align-top text-sm text-gray-700";
