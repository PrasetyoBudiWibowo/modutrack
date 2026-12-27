"use client";

import Swal from "sweetalert2";
import { getBerkas, unggahBerkas } from "@/service/hrd/karyawanDokumenService";
import type { PenempatanBaris, StatusTampil, YaTidak } from "@/service/hrd/karyawanDetailService";
import { todayLocal } from "@/src/lib/format";
import { useMuat } from "./useMuat";

export type PenempatanLengkap = PenempatanBaris & {
  kd_perusahaan: string;
  kd_divisi: string | null;
  kd_departemen: string | null;
  kd_jenis_penempatan: string;
  jumlah_dokumen?: number;
  kembali_otomatis?: boolean;
};

export const hitungStatus = (
  mulai: string,
  selesai: string | null,
  dibatalkan: YaTidak,
): StatusTampil => {
  if (dibatalkan === "YA") return "DIBATALKAN";

  const hariIni = todayLocal();

  if (mulai > hariIni) return "AKAN_DATANG";
  if (selesai && selesai < hariIni) return "BERAKHIR";

  return "BERJALAN";
};

export type DokumenPenempatanTertunda = {
  kd_penempatan: string;
  judul: string;
  nomor: string | null;
  pesan: string | null;
};

export const judulSkPenempatan = (
  jenis: string | null | undefined,
  nomorSk: string | null | undefined,
) =>
  `SK ${jenis ?? "PENEMPATAN"}${nomorSk ? ` ${nomorSk}` : ""}`
    .replace(/\s+/g, " ")
    .trim()
    .toUpperCase()
    .slice(0, 200);

export function useKategoriSkPenempatan(kd: string) {
  const m = useMuat(() => getBerkas(kd), `kategori-sk|${kd}`, "Kategori berkas gagal dimuat");
  const kategori =
    m.data?.data.kategori.find((k) => k.kode.toUpperCase() === "SK_PENEMPATAN") ?? null;

  return {
    kdKategori: kategori?.kd_kategori_berkas ?? null,
    batas: m.data?.data.batas ?? null,
    memuat: m.memuat,
    galat: m.galat,
    muatUlang: m.muatUlang,
  };
}

export const unggahSkPenempatan = (
  kd: string,
  kdKategori: string,
  tujuan: Pick<DokumenPenempatanTertunda, "kd_penempatan" | "judul" | "nomor">,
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
      kd_penempatan: tujuan.kd_penempatan,
    },
    onProgres,
  );

export async function mintaAlasan(o: {
  title: string;
  text: string;
  tombol: string;
}): Promise<string | null> {
  const hasil = await Swal.fire({
    icon: "warning",
    title: o.title,
    text: o.text,
    input: "text",
    inputPlaceholder: "ALASAN",
    didOpen: () => {
      const el = Swal.getInput();

      el?.addEventListener("input", () => {
        const { selectionStart: awal, selectionEnd: akhir } = el;

        el.value = el.value.toUpperCase();
        el.setSelectionRange(awal, akhir);
      });
    },
    inputValidator: (v: string) => (v.trim().length < 5 ? "Alasan minimal 5 karakter" : undefined),
    preConfirm: (v: string) => v.trim().toUpperCase(),
    showCancelButton: true,
    confirmButtonText: o.tombol,
    cancelButtonText: "Kembali",
    confirmButtonColor: "#dc2626",
  });

  return hasil.isConfirmed ? String(hasil.value).trim() : null;
}
