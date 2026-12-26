"use client";

import {
  useEffect,
  useRef,
  useState,
  type ChangeEvent,
  type DragEvent,
  type ReactNode,
} from "react";
import { FileUp, X } from "lucide-react";
import { formatUkuran } from "@/service/hrd/karyawanBerkasService";
import {
  getBerkas,
  periksaFileBerkas,
  unggahBerkas,
  type BatasBerkas,
} from "@/service/hrd/karyawanDokumenService";
import { useMuat } from "./useMuat";

export const inputCls =
  "w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-gray-50";
export const labelCls = "mb-1 block text-sm font-medium text-gray-700";

/** Isian teks selalu huruf kapital; posisi kursor dipertahankan saat mengetik di tengah teks. */
export const kapitalkan =
  (set: (nilai: string) => void) => (e: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const el = e.target;
    const { selectionStart: awal, selectionEnd: akhir } = el;

    set(el.value.toUpperCase());

    requestAnimationFrame(() => {
      if (awal !== null && akhir !== null) el.setSelectionRange(awal, akhir);
    });
  };

// ---------------------------------------------------------------- tanggal (string TTTT-BB-HH)

const pecah = (iso: string) => {
  const [t, b, h] = iso.split("-").map(Number);
  return { t, b, h };
};

const susun = (t: number, b: number, h: number) =>
  `${String(t).padStart(4, "0")}-${String(b).padStart(2, "0")}-${String(h).padStart(2, "0")}`;

export const geserHari = (iso: string, n: number): string => {
  const d = new Date(`${iso}T00:00:00Z`);
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
};

const tambahBulan = (iso: string, n: number): string => {
  const { t, b, h } = pecah(iso);
  const urut = t * 12 + (b - 1) + n;
  const tahun = Math.floor(urut / 12);
  const bulan = (urut % 12) + 1;
  const maks = new Date(Date.UTC(tahun, bulan, 0)).getUTCDate();

  return susun(tahun, bulan, Math.min(h, maks));
};

/** Jumlah bulan penuh dari a ke b bila tanggalnya sama, selain itu null. */
const bulanPenuh = (a: string, b: string): number | null => {
  const x = pecah(a);
  const y = pecah(b);

  if (x.h !== y.h) return null;

  const n = (y.t - x.t) * 12 + (y.b - x.b);

  return n > 0 ? n : null;
};

/** Usulan tanggal selesai perpanjangan: lamanya (dalam bulan) sama dengan kontrak sebelumnya. */
export const usulanSelesai = (
  lamaMulai: string | null,
  lamaSelesai: string | null,
  mulaiBaru: string,
): string => {
  if (!lamaMulai || !lamaSelesai) return "";

  const n = bulanPenuh(lamaMulai, geserHari(lamaSelesai, 1));

  return n ? geserHari(tambahBulan(mulaiBaru, n), -1) : "";
};

// ---------------------------------------------------------------- kerangka modal

export function Modal({
  judul,
  onTutup,
  terkunci = false,
  footer,
  children,
}: {
  judul: string;
  onTutup: () => void;
  terkunci?: boolean;
  footer: ReactNode;
  children: ReactNode;
}) {
  useEffect(() => {
    const tutupDenganEsc = (e: KeyboardEvent) => {
      if (e.key === "Escape" && !terkunci) onTutup();
    };

    window.addEventListener("keydown", tutupDenganEsc);
    return () => window.removeEventListener("keydown", tutupDenganEsc);
  }, [terkunci, onTutup]);

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div
        role="dialog"
        aria-modal="true"
        className="flex max-h-[90vh] w-full max-w-xl flex-col rounded-2xl bg-white shadow-xl"
      >
        <header className="flex items-center justify-between border-b border-gray-100 px-5 py-4">
          <h2 className="text-base font-semibold text-gray-800">{judul}</h2>
          <button
            type="button"
            onClick={onTutup}
            disabled={terkunci}
            aria-label="Tutup"
            className="rounded-lg p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700
              disabled:opacity-40"
          >
            <X size={18} />
          </button>
        </header>

        <div className="space-y-4 overflow-y-auto px-5 py-4">{children}</div>

        <footer className="flex justify-end gap-3 border-t border-gray-100 px-5 py-3">
          {footer}
        </footer>
      </div>
    </div>
  );
}

export const tombolBatal =
  "rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-50 disabled:opacity-50";
export const tombolUtama =
  "inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600 disabled:opacity-60";

export function BarProgres({ persen }: { persen: number }) {
  return (
    <div>
      <div className="h-2 overflow-hidden rounded-full bg-gray-100">
        <div className="h-full bg-blue-500 transition-all" style={{ width: `${persen}%` }} />
      </div>
      <p className="mt-1 text-xs text-gray-500">
        {persen < 100 ? `Mengunggah ${persen}%` : "Memproses berkas..."}
      </p>
    </div>
  );
}

const BATAS_SEMENTARA: BatasBerkas = { gambar_kb: 5120, pdf_kb: 10240 };

export function PemilihPdf({
  file,
  batas,
  disabled,
  onPilih,
}: {
  file: File | null;
  batas: BatasBerkas | null;
  disabled?: boolean;
  onPilih: (file: File | null, pesan: string | null) => void;
}) {
  const inputRef = useRef<HTMLInputElement>(null);
  const [diseret, setDiseret] = useState(false);
  const pakai = batas ?? BATAS_SEMENTARA;

  const pilih = (f: File | undefined) => {
    if (!f || disabled) return;

    const salah = periksaFileBerkas(f, pakai);

    onPilih(salah ? null : f, salah);
  };

  const saatSeret = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setDiseret(e.type === "dragover" || e.type === "dragenter");
  };

  const saatLepas = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setDiseret(false);
    pilih(e.dataTransfer.files?.[0]);
  };

  return (
    <>
      <div
        onDragEnter={saatSeret}
        onDragOver={saatSeret}
        onDragLeave={saatSeret}
        onDrop={saatLepas}
        onClick={() => !disabled && inputRef.current?.click()}
        className={`flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2
          border-dashed px-4 py-5 text-center transition ${
            diseret ? "border-blue-400 bg-blue-50" : "border-gray-300 hover:bg-gray-50"
          }`}
      >
        <FileUp size={22} className="text-gray-400" />
        {file ? (
          <>
            <p className="text-sm font-medium break-all text-gray-800">{file.name}</p>
            <p className="text-xs text-gray-500">
              {formatUkuran(file.size)} · klik untuk mengganti file
            </p>
          </>
        ) : (
          <>
            <p className="text-sm text-gray-700">Seret file ke sini atau klik untuk memilih</p>
            <p className="text-xs text-gray-400">
              Hanya PDF · maksimal {Math.round(pakai.pdf_kb / 1024)} MB
            </p>
          </>
        )}
      </div>
      <input
        ref={inputRef}
        type="file"
        accept="application/pdf"
        className="hidden"
        onChange={(e) => {
          pilih(e.target.files?.[0]);
          e.target.value = "";
        }}
      />
    </>
  );
}

export type DokumenTertunda = {
  kd_kontrak: string;
  judul: string;
  nomor: string | null;
  pesan: string | null;
};

export const judulDokumenKontrak = (
  kodeJenis: string | null | undefined,
  nomor: string | null | undefined,
) =>
  `KONTRAK ${kodeJenis ?? ""}${nomor ? ` ${nomor}` : ""}`
    .replace(/\s+/g, " ")
    .trim()
    .toUpperCase()
    .slice(0, 200);

export function useKategoriKontrak(kd: string) {
  const m = useMuat(() => getBerkas(kd), `kategori-kontrak|${kd}`, "Kategori berkas gagal dimuat");
  const kategori = m.data?.data.kategori.find((k) => k.kode.toUpperCase() === "KONTRAK") ?? null;

  return {
    kdKategori: kategori?.kd_kategori_berkas ?? null,
    batas: m.data?.data.batas ?? null,
    memuat: m.memuat,
    galat: m.galat,
    muatUlang: m.muatUlang,
  };
}

export const unggahDokumenKontrak = (
  kd: string,
  kdKategori: string,
  tujuan: Pick<DokumenTertunda, "kd_kontrak" | "judul" | "nomor">,
  file: File,
  onProgres: (persen: number) => void,
) =>
  unggahBerkas(
    kd,
    file,
    {
      kd_kategori_berkas: kdKategori,
      judul: tujuan.judul,
      nomor_dokumen: tujuan.nomor ?? "",
      kd_kontrak: tujuan.kd_kontrak,
    },
    onProgres,
  );
