"use client";

import { useState } from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import {
  getRiwayatPerubahan,
  type BagianRiwayat,
  type RiwayatPerubahanBaris,
} from "@/service/hrd/karyawanDetailService";
import { formatTanggal } from "@/src/lib/format";
import { useMuat } from "./useMuat";
import { BadgeKecil, Kartu, Kosong, PanelGalat, PanelMemuat, kapital } from "./komponenDetail";

const PER_HALAMAN = 15;
const MAKS_KUNCI = 5;

const BAGIAN: { nilai: BagianRiwayat | ""; label: string }[] = [
  { nilai: "", label: "Semua bagian" },
  { nilai: "KARYAWAN", label: "Karyawan" },
  { nilai: "PROFIL", label: "Profil" },
  { nilai: "IDENTITAS", label: "Identitas" },
  { nilai: "ALAMAT", label: "Alamat" },
  { nilai: "KELUARGA", label: "Keluarga" },
  { nilai: "REKENING", label: "Rekening" },
  { nilai: "PENDIDIKAN", label: "Pendidikan" },
  { nilai: "PENGALAMAN", label: "Pengalaman" },
  { nilai: "DOKUMEN", label: "Dokumen" },
  { nilai: "KONTRAK", label: "Kontrak" },
  { nilai: "PENEMPATAN", label: "Penempatan" },
  { nilai: "ATASAN", label: "Atasan" },
  { nilai: "STATUS_KERJA", label: "Status kerja" },
  { nilai: "AKUN", label: "Akun" },
];

const BAGIAN_RAHASIA: BagianRiwayat[] = ["IDENTITAS", "REKENING"];

const RE_TANGGAL_ISO = /^\d{4}-\d{2}-\d{2}$/;

const teksNilai = (v: unknown): string => {
  if (v === null || v === undefined || v === "") return "-";
  if (typeof v === "object") return JSON.stringify(v);
  if (typeof v === "string" && RE_TANGGAL_ISO.test(v)) return formatTanggal(v);
  return String(v);
};

type BarisRiwayat = RiwayatPerubahanBaris & { kode_jenis?: string; kd_rujukan?: string | null };

const tgl = (v: unknown) => (typeof v === "string" && v ? formatTanggal(v) : "-");

const periodeKontrak = (n: Record<string, unknown>) =>
  `${tgl(n.tgl_mulai ?? n.tgl_efektif)} - ${n.tgl_selesai ? tgl(n.tgl_selesai) : "tanpa batas akhir"}`;

function ringkasKontrak(r: BarisRiwayat): [string, string][] | null {
  if (r.bagian !== "KONTRAK") return null;

  const lama = r.nilai_lama ?? {};
  const baru = r.nilai_baru ?? {};
  const baris: [string, string][] = [];

  if (r.kode_jenis === "DIBATALKAN") {
    if (r.kd_rujukan) baris.push(["Kontrak yang dibatalkan", r.kd_rujukan]);
    baris.push(["Periode", periodeKontrak(lama)]);
    if (lama.nomor_kontrak) baris.push(["Nomor kontrak", String(lama.nomor_kontrak)]);
    if (baru.kontrak_dibuka_kembali)
      baris.push(["Kontrak sebelumnya dibuka kembali", String(baru.kontrak_dibuka_kembali)]);

    return baris;
  }

  if (r.kode_jenis === "KONTRAK_DIPERPANJANG") {
    baris.push([
      "Menyambung kontrak",
      String(lama.kd_kontrak ?? baru.kd_kontrak_sebelumnya ?? "-"),
    ]);
    if (r.kd_rujukan) baris.push(["Kontrak baru", r.kd_rujukan]);
    baris.push(["Periode baru", periodeKontrak(baru)]);
    if (baru.perpanjangan_ke !== undefined && baru.perpanjangan_ke !== null)
      baris.push(["Perpanjangan ke", String(baru.perpanjangan_ke)]);
    if (baru.nomor_kontrak) baris.push(["Nomor kontrak", String(baru.nomor_kontrak)]);

    return baris;
  }

  return null;
}

function Perubahan({ r }: { r: BarisRiwayat }) {
  const ringkas = ringkasKontrak(r);

  if (ringkas) {
    return (
      <ul className="mt-1.5 space-y-0.5 text-xs text-gray-600">
        {ringkas.map(([label, nilai]) => (
          <li key={label}>
            <span className="text-gray-400">{label}:</span> {nilai}
          </li>
        ))}
      </ul>
    );
  }

  if (BAGIAN_RAHASIA.includes(r.bagian)) {
    return (
      <p className="mt-1 text-xs text-gray-400">
        Isi perubahan tidak ditampilkan karena data rahasia.
      </p>
    );
  }

  const lama = r.nilai_lama ?? {};
  const baru = r.nilai_baru ?? {};
  const kunci = Array.from(new Set([...Object.keys(lama), ...Object.keys(baru)]));

  if (kunci.length === 0) return null;

  return (
    <ul className="mt-1.5 space-y-0.5 text-xs text-gray-600">
      {kunci.slice(0, MAKS_KUNCI).map((k) => (
        <li key={k}>
          <span className="text-gray-400">{kapital(k)}:</span>{" "}
          {r.nilai_lama && <span className="text-red-600 line-through">{teksNilai(lama[k])}</span>}
          {r.nilai_lama && r.nilai_baru && " → "}
          {r.nilai_baru && <span className="text-green-700">{teksNilai(baru[k])}</span>}
        </li>
      ))}
      {kunci.length > MAKS_KUNCI && (
        <li className="text-gray-400">dan {kunci.length - MAKS_KUNCI} isian lainnya</li>
      )}
    </ul>
  );
}

export default function TabRiwayat({ kd }: { kd: string }) {
  const [bagian, setBagian] = useState<BagianRiwayat | "">("");
  const [halaman, setHalaman] = useState(1);

  const m = useMuat(
    () => getRiwayatPerubahan(kd, { bagian, page: halaman, per_page: PER_HALAMAN }),
    `${kd}|${bagian}|${halaman}`,
    "Riwayat perubahan gagal dimuat",
  );

  const h = m.data?.data;

  return (
    <Kartu
      judul="Riwayat perubahan"
      aksi={
        <select
          value={bagian}
          onChange={(e) => {
            setBagian(e.target.value as BagianRiwayat | "");
            setHalaman(1);
          }}
          className="rounded-xl border border-gray-300 bg-white px-3 py-1.5 text-sm outline-none
            focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
        >
          {BAGIAN.map((b) => (
            <option key={b.nilai} value={b.nilai}>
              {b.label}
            </option>
          ))}
        </select>
      }
    >
      {m.memuat ? (
        <PanelMemuat />
      ) : m.galat ? (
        <PanelGalat pesan={m.galat} onUlang={m.muatUlang} />
      ) : !h || h.data.length === 0 ? (
        <Kosong teks="Belum ada riwayat perubahan" />
      ) : (
        <>
          <ul className="divide-y divide-gray-100">
            {h.data.map((r) => (
              <li key={r.kd_riwayat_karyawan} className="py-3 first:pt-0 last:pb-0">
                <div className="flex flex-wrap items-center gap-2">
                  <BadgeKecil cls="bg-blue-100 text-blue-700">{kapital(r.bagian)}</BadgeKecil>
                  <span className="text-sm font-medium text-gray-800">{kapital(r.jenis)}</span>
                  <span className="text-xs text-gray-400">
                    {formatTanggal(r.tgl_input)} · {r.user_input}
                  </span>
                </div>
                {r.tgl_berlaku && (
                  <p className="mt-0.5 text-xs text-gray-500">
                    Berlaku {formatTanggal(r.tgl_berlaku)}
                  </p>
                )}
                {r.alasan && <p className="mt-0.5 text-xs text-gray-500">Alasan: {r.alasan}</p>}
                <Perubahan r={r} />
              </li>
            ))}
          </ul>

          {h.last_page > 1 && (
            <div
              className="mt-4 flex items-center justify-between border-t border-gray-100 pt-3
                text-sm text-gray-500"
            >
              <span>
                Halaman {h.page} dari {h.last_page} · {h.total} catatan
              </span>
              <div className="flex gap-2">
                <button
                  type="button"
                  disabled={h.page <= 1}
                  onClick={() => setHalaman(h.page - 1)}
                  className="inline-flex items-center rounded-xl border border-gray-300 p-1.5
                    transition hover:bg-gray-50 disabled:opacity-40"
                >
                  <ChevronLeft size={16} />
                </button>
                <button
                  type="button"
                  disabled={h.page >= h.last_page}
                  onClick={() => setHalaman(h.page + 1)}
                  className="inline-flex items-center rounded-xl border border-gray-300 p-1.5
                    transition hover:bg-gray-50 disabled:opacity-40"
                >
                  <ChevronRight size={16} />
                </button>
              </div>
            </div>
          )}
        </>
      )}
    </Kartu>
  );
}
