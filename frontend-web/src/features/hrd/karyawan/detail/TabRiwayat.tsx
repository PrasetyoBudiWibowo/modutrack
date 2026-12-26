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

/** Nilai pada bagian ini tidak ditampilkan karena memuat data rahasia (nomor identitas, rekening). */
const BAGIAN_RAHASIA: BagianRiwayat[] = ["IDENTITAS", "REKENING"];

const teksNilai = (v: unknown): string => {
  if (v === null || v === undefined || v === "") return "-";
  if (typeof v === "object") return JSON.stringify(v);
  return String(v);
};

function Perubahan({ r }: { r: RiwayatPerubahanBaris }) {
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
