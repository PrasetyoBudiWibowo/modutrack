"use client";

import { useEffect, useRef, useState, type ChangeEvent, type DragEvent } from "react";
import { toast } from "sonner";
import { FileUp, LoaderCircle, X } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import {
  periksaFileBerkas,
  unggahBerkas,
  type BatasBerkas,
  type BerkasBaris,
  type KategoriBerkas,
} from "@/service/hrd/karyawanDokumenService";
import { getRiwayatKontrak, getRiwayatPenempatan } from "@/service/hrd/karyawanDetailService";
import { formatUkuran } from "@/service/hrd/karyawanBerkasService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import { useMuat } from "./useMuat";

type Props = {
  kd: string;
  kategori: KategoriBerkas[];
  batas: BatasBerkas;
  /** Kategori yang sudah terpilih (unggah cepat atau ganti berkas). */
  kategoriAwal?: string;
  /** Berkas yang diganti versinya (kategori ikut terkunci). */
  mengganti?: BerkasBaris;
  /** Jumlah berkas aktif per kategori, untuk peringatan "akan menggantikan". */
  jumlahAktif: Record<string, number>;
  onTutup: () => void;
  onSelesai: () => void;
};

const inputCls =
  "w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-gray-50";
const labelCls = "mb-1 block text-sm font-medium text-gray-700";

/** Isian teks selalu huruf kapital; posisi kursor dipertahankan saat mengetik di tengah teks. */
const kapitalkan = (set: (nilai: string) => void) => (e: ChangeEvent<HTMLInputElement>) => {
  const el = e.target;
  const { selectionStart: awal, selectionEnd: akhir } = el;

  set(el.value.toUpperCase());

  requestAnimationFrame(() => {
    if (awal !== null && akhir !== null) el.setSelectionRange(awal, akhir);
  });
};

export default function DialogBerkas({
  kd,
  kategori,
  batas,
  kategoriAwal,
  mengganti,
  jumlahAktif,
  onTutup,
  onSelesai,
}: Props) {
  const inputRef = useRef<HTMLInputElement>(null);

  const [kdKategori, setKdKategori] = useState(mengganti?.kd_kategori_berkas ?? kategoriAwal ?? "");
  const [file, setFile] = useState<File | null>(null);
  const [judul, setJudul] = useState((mengganti?.judul ?? "").toUpperCase());
  const [nomor, setNomor] = useState((mengganti?.nomor_dokumen ?? "").toUpperCase());
  const [terbit, setTerbit] = useState("");
  const [kedaluwarsa, setKedaluwarsa] = useState("");
  const [kdKontrak, setKdKontrak] = useState(mengganti?.kd_kontrak ?? "");
  const [kdPenempatan, setKdPenempatan] = useState(mengganti?.kd_penempatan ?? "");
  const [diseret, setDiseret] = useState(false);
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengunggah, setMengunggah] = useState(false);
  const [progres, setProgres] = useState(0);

  const terpilih = kategori.find((k) => k.kd_kategori_berkas === kdKategori);
  const kode = terpilih?.kode.toUpperCase() ?? "";
  const terkunci = Boolean(mengganti);

  const induk = useMuat(
    async () => {
      if (kode === "KONTRAK")
        return {
          jenis: "kontrak" as const,
          kontrak: (await getRiwayatKontrak(kd)).data,
          penempatan: [],
        };
      if (kode === "SK_PENEMPATAN")
        return {
          jenis: "penempatan" as const,
          kontrak: [],
          penempatan: (await getRiwayatPenempatan(kd)).data,
        };
      return null;
    },
    `${kd}|${kode}`,
    "Daftar kontrak/penempatan gagal dimuat",
  );

  useEffect(() => {
    const tutupDenganEsc = (e: KeyboardEvent) => {
      if (e.key === "Escape" && !mengunggah) onTutup();
    };

    window.addEventListener("keydown", tutupDenganEsc);
    return () => window.removeEventListener("keydown", tutupDenganEsc);
  }, [mengunggah, onTutup]);

  const pilihFile = (f: File | undefined) => {
    if (!f || mengunggah) return;

    const salah = periksaFileBerkas(f, batas);

    if (salah) {
      setPesan(salah);
      setFile(null);
      return;
    }

    setPesan(null);
    setFile(f);
  };

  const saatSeret = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setDiseret(e.type === "dragover" || e.type === "dragenter");
  };

  const saatLepas = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setDiseret(false);
    pilihFile(e.dataTransfer.files?.[0]);
  };

  const akanMenggantikan =
    !mengganti && terpilih?.boleh_banyak === "TIDAK" && (jumlahAktif[kdKategori] ?? 0) > 0;

  const kirim = async () => {
    if (!terpilih) return setPesan("Pilih kategori berkas dulu");
    if (!file) return setPesan("Pilih file dulu");
    if (kode === "KONTRAK" && !kdKontrak) return setPesan("Pilih kontrak yang berkasnya diunggah");
    if (kode === "SK_PENEMPATAN" && !kdPenempatan)
      return setPesan("Pilih penempatan yang SK-nya diunggah");
    if (terbit && kedaluwarsa && kedaluwarsa < terbit)
      return setPesan("Tanggal kedaluwarsa tidak boleh sebelum tanggal terbit");

    setPesan(null);
    setProgres(0);
    setMengunggah(true);

    try {
      const r = await unggahBerkas(
        kd,
        file,
        {
          kd_kategori_berkas: kdKategori,
          judul: judul.trim(),
          nomor_dokumen: nomor.trim(),
          tgl_terbit: terbit,
          tgl_kedaluwarsa: terpilih.punya_kedaluwarsa === "YA" ? kedaluwarsa : "",
          kd_kontrak: kode === "KONTRAK" ? kdKontrak : "",
          kd_penempatan: kode === "SK_PENEMPATAN" ? kdPenempatan : "",
          kd_dokumen_diganti: mengganti?.kd_dokumen,
        },
        setProgres,
      );

      toast.success(r.message);
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Berkas gagal diunggah"));
      setMengunggah(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div
        role="dialog"
        aria-modal="true"
        className="flex max-h-[90vh] w-full max-w-xl flex-col rounded-2xl bg-white shadow-xl"
      >
        <header className="flex items-center justify-between border-b border-gray-100 px-5 py-4">
          <h2 className="text-base font-semibold text-gray-800">
            {mengganti ? `Ganti berkas: ${mengganti.judul}` : "Unggah berkas"}
          </h2>
          <button
            type="button"
            onClick={onTutup}
            disabled={mengunggah}
            aria-label="Tutup"
            className="rounded-lg p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700
              disabled:opacity-40"
          >
            <X size={18} />
          </button>
        </header>

        <div className="space-y-4 overflow-y-auto px-5 py-4">
          <div>
            <label className={labelCls}>Kategori</label>
            <select
              value={kdKategori}
              onChange={(e) => setKdKategori(e.target.value)}
              disabled={terkunci || mengunggah}
              className={inputCls}
            >
              <option value="">Pilih kategori</option>
              {kategori.map((k) => (
                <option key={k.kd_kategori_berkas} value={k.kd_kategori_berkas}>
                  {k.nama}
                </option>
              ))}
            </select>
            {terpilih?.keterangan && (
              <p className="mt-1 text-xs text-gray-400">{terpilih.keterangan}</p>
            )}
          </div>

          {akanMenggantikan && (
            <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700">
              Kategori ini hanya menyimpan satu berkas aktif. Berkas yang ada sekarang akan
              digantikan dan tetap tersimpan sebagai versi lama.
            </p>
          )}

          {kode === "KONTRAK" && (
            <div>
              <label className={labelCls}>Kontrak</label>
              {induk.memuat ? (
                <p className="text-sm text-gray-400">Memuat...</p>
              ) : (
                <select
                  value={kdKontrak}
                  onChange={(e) => setKdKontrak(e.target.value)}
                  disabled={terkunci || mengunggah}
                  className={inputCls}
                >
                  <option value="">Pilih kontrak</option>
                  {induk.data?.kontrak
                    .filter((k) => k.dibatalkan === "TIDAK")
                    .map((k) => (
                      <option key={k.kd_kontrak} value={k.kd_kontrak}>
                        {`${k.jenis?.nama ?? "-"} · ${formatTanggal(k.tgl_mulai ?? k.tgl_efektif)} - ${k.tgl_selesai ? formatTanggal(k.tgl_selesai) : "tanpa batas akhir"}`}
                      </option>
                    ))}
                </select>
              )}
              {induk.galat && <p className="mt-1 text-xs text-red-600">{induk.galat}</p>}
            </div>
          )}

          {kode === "SK_PENEMPATAN" && (
            <div>
              <label className={labelCls}>Penempatan</label>
              {induk.memuat ? (
                <p className="text-sm text-gray-400">Memuat...</p>
              ) : (
                <select
                  value={kdPenempatan}
                  onChange={(e) => setKdPenempatan(e.target.value)}
                  disabled={terkunci || mengunggah}
                  className={inputCls}
                >
                  <option value="">Pilih penempatan</option>
                  {induk.data?.penempatan
                    .filter((p) => p.dibatalkan === "TIDAK")
                    .map((p) => (
                      <option key={p.kd_penempatan} value={p.kd_penempatan}>
                        {`${p.jenis?.nama ?? "-"} · ${formatTanggal(p.tgl_mulai)} - ${p.tgl_selesai ? formatTanggal(p.tgl_selesai) : "sekarang"}`}
                      </option>
                    ))}
                </select>
              )}
              {induk.galat && <p className="mt-1 text-xs text-red-600">{induk.galat}</p>}
            </div>
          )}

          <div>
            <label className={labelCls}>File</label>
            <div
              onDragEnter={saatSeret}
              onDragOver={saatSeret}
              onDragLeave={saatSeret}
              onDrop={saatLepas}
              onClick={() => !mengunggah && inputRef.current?.click()}
              className={`flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2
                border-dashed px-4 py-6 text-center transition ${
                  diseret ? "border-blue-400 bg-blue-50" : "border-gray-300 hover:bg-gray-50"
                }`}
            >
              <FileUp size={24} className="text-gray-400" />
              {file ? (
                <>
                  <p className="text-sm font-medium break-all text-gray-800">{file.name}</p>
                  <p className="text-xs text-gray-500">
                    {formatUkuran(file.size)} · klik untuk mengganti file
                  </p>
                </>
              ) : (
                <>
                  <p className="text-sm text-gray-700">
                    Seret file ke sini atau klik untuk memilih
                  </p>
                  <p className="text-xs text-gray-400">
                    Hanya PDF · maksimal {Math.round(batas.pdf_kb / 1024)} MB
                  </p>
                </>
              )}
            </div>
            <input
              ref={inputRef}
              type="file"
              // accept="application/pdf,image/jpeg,image/png"
              accept="application/pdf"
              className="hidden"
              onChange={(e) => {
                pilihFile(e.target.files?.[0]);
                e.target.value = "";
              }}
            />
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div className="sm:col-span-2">
              <label className={labelCls}>Judul</label>
              <input
                value={judul}
                onChange={kapitalkan(setJudul)}
                maxLength={200}
                disabled={mengunggah}
                placeholder="Kosongkan untuk memakai nama file"
                className={`${inputCls} uppercase`}
              />
            </div>
            <div>
              <label className={labelCls}>Nomor dokumen</label>
              <input
                value={nomor}
                onChange={kapitalkan(setNomor)}
                maxLength={100}
                disabled={mengunggah}
                className={`${inputCls} uppercase`}
              />
            </div>
            <div>
              <label className={labelCls}>Tanggal terbit</label>
              <InputTanggal value={terbit} onChange={setTerbit} disabled={mengunggah} />
            </div>
            {terpilih?.punya_kedaluwarsa === "YA" && (
              <div>
                <label className={labelCls}>Tanggal kedaluwarsa</label>
                <InputTanggal
                  value={kedaluwarsa}
                  onChange={setKedaluwarsa}
                  min={terbit || undefined}
                  disabled={mengunggah}
                />
              </div>
            )}
          </div>

          {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}

          {mengunggah && (
            <div>
              <div className="h-2 overflow-hidden rounded-full bg-gray-100">
                <div
                  className="h-full bg-blue-500 transition-all"
                  style={{ width: `${progres}%` }}
                />
              </div>
              <p className="mt-1 text-xs text-gray-500">
                {progres < 100 ? `Mengunggah ${progres}%` : "Memproses berkas..."}
              </p>
            </div>
          )}
        </div>

        <footer className="flex justify-end gap-3 border-t border-gray-100 px-5 py-3">
          <button
            type="button"
            onClick={onTutup}
            disabled={mengunggah}
            className="rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700 transition
              hover:bg-gray-50 disabled:opacity-50"
          >
            Batal
          </button>
          <button
            type="button"
            onClick={kirim}
            disabled={mengunggah}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
              font-medium text-white transition hover:bg-blue-600 disabled:opacity-60"
          >
            {mengunggah && <LoaderCircle size={16} className="animate-spin" />}
            {mengganti ? "Ganti berkas" : "Unggah"}
          </button>
        </footer>
      </div>
    </div>
  );
}
