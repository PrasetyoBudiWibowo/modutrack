"use client";

import {
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  LabelList,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { ItemJumlah } from "@/service/hrd/dashboardHrdService";

const BIRU = "#3b82f6";
const PALET = ["#3b82f6", "#14b8a6", "#f59e0b", "#8b5cf6", "#ef4444", "#64748b"];
const WARNA_KELAMIN: Record<string, string> = {
  L: "#3b82f6",
  P: "#ec4899",
  "-": "#9ca3af",
};

const angka = (n: number) => n.toLocaleString("id-ID");

export function BatangMendatar({ data, warna = BIRU }: { data: ItemJumlah[]; warna?: string }) {
  const tinggi = Math.max(160, data.length * 38 + 24);

  return (
    <ResponsiveContainer width="100%" height={tinggi}>
      <BarChart data={data} layout="vertical" margin={{ top: 0, right: 36, bottom: 0, left: 0 }}>
        <CartesianGrid horizontal={false} stroke="#f1f5f9" />
        <XAxis type="number" allowDecimals={false} hide />
        <YAxis
          type="category"
          dataKey="nama"
          width={170}
          tick={{ fontSize: 12, fill: "#4b5563" }}
          tickLine={false}
          axisLine={false}
          interval={0}
        />
        <Tooltip cursor={{ fill: "#f8fafc" }} formatter={(v) => [angka(Number(v)), "Karyawan"]} />
        <Bar dataKey="jumlah" fill={warna} radius={[0, 6, 6, 0]} barSize={20}>
          <LabelList dataKey="jumlah" position="right" style={{ fontSize: 12, fill: "#374151" }} />
        </Bar>
      </BarChart>
    </ResponsiveContainer>
  );
}

export function Donat({
  data,
  warna,
}: {
  data: (ItemJumlah & { kode?: string | null })[];
  warna: (item: ItemJumlah & { kode?: string | null }, indeks: number) => string;
}) {
  const total = data.reduce((a, d) => a + d.jumlah, 0);
  // irisan berjumlah nol tidak digambar, tetapi tetap muncul di keterangan
  const tampil = data.filter((d) => d.jumlah > 0);

  return (
    <div>
      <div className="relative">
        <ResponsiveContainer width="100%" height={200}>
          <PieChart>
            <Pie
              data={tampil}
              dataKey="jumlah"
              nameKey="nama"
              innerRadius={62}
              outerRadius={90}
              paddingAngle={tampil.length > 1 ? 2 : 0}
              stroke="none"
            >
              {tampil.map((d, i) => (
                <Cell key={d.nama} fill={warna(d, i)} />
              ))}
            </Pie>
            <Tooltip formatter={(v, n) => [angka(Number(v)), String(n)]} />
          </PieChart>
        </ResponsiveContainer>

        <div
          className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center"
        >
          <span className="text-2xl font-bold text-gray-800">{angka(total)}</span>
          <span className="text-xs text-gray-500">karyawan</span>
        </div>
      </div>

      <ul className="mt-2 space-y-1 text-sm">
        {data.map((d, i) => (
          <li key={d.nama} className="flex items-center gap-2">
            <span
              className="h-2.5 w-2.5 shrink-0 rounded-full"
              style={{ backgroundColor: warna(d, i) }}
            />
            <span className="min-w-0 flex-1 truncate text-gray-700">{d.nama}</span>
            <span className="font-medium text-gray-800">{angka(d.jumlah)}</span>
            <span className="w-12 text-right text-xs text-gray-500">
              {total > 0 ? Math.round((d.jumlah / total) * 100) : 0}%
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}

export const warnaKelamin = (d: { kode?: string | null }) =>
  WARNA_KELAMIN[d.kode ?? "-"] ?? WARNA_KELAMIN["-"];

export const warnaPalet = (_d: unknown, i: number) => PALET[i % PALET.length];

export function BatangBulanan({ data }: { data: { nama: string; jumlah: number }[] }) {
  return (
    <ResponsiveContainer width="100%" height={260}>
      <BarChart data={data} margin={{ top: 20, right: 8, bottom: 0, left: -20 }}>
        <CartesianGrid vertical={false} stroke="#f1f5f9" />
        <XAxis
          dataKey="nama"
          tick={{ fontSize: 12, fill: "#4b5563" }}
          tickLine={false}
          axisLine={false}
        />
        <YAxis
          allowDecimals={false}
          tick={{ fontSize: 12, fill: "#9ca3af" }}
          tickLine={false}
          axisLine={false}
        />
        <Tooltip
          cursor={{ fill: "#f8fafc" }}
          formatter={(v) => [angka(Number(v)), "Karyawan masuk"]}
        />
        <Bar dataKey="jumlah" fill={BIRU} radius={[6, 6, 0, 0]} maxBarSize={36}>
          <LabelList
            dataKey="jumlah"
            position="top"
            formatter={(v) => (Number(v) > 0 ? String(v) : "")}
            style={{ fontSize: 12, fill: "#374151" }}
          />
        </Bar>
      </BarChart>
    </ResponsiveContainer>
  );
}
