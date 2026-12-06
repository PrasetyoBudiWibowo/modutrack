import type { Jabatan } from "@/service/hrd/jabatanService";
import type {
  BentukExportJabatan,
  CakupanExportJabatan,
  ExportJabatanParams,
} from "@/service/export/exportJabatanService";
import { descendantIds } from "@/src/lib/jabatanTree";

// Pilihan yang diisi pengguna di jendela export. Dipakai bersama oleh jendela Excel dan PDF.
export interface OpsiExportJabatan {
  cakupan: CakupanExportJabatan;
  kdPerusahaan: string[];
  kdAkar: string;
  sertakanAkar: boolean;
  sertakanNonaktif: boolean;
  kolomTambahan: boolean;
  bentuk: BentukExportJabatan;
}

export const OPSI_AWAL: OpsiExportJabatan = {
  cakupan: "tampilan",
  kdPerusahaan: [],
  kdAkar: "",
  sertakanAkar: true,
  sertakanNonaktif: true,
  kolomTambahan: true,
  bentuk: "datar",
};

export interface PilihanBentuk {
  nilai: BentukExportJabatan;
  judul: string;
  info: string;
}

// Perkiraan jumlah baris untuk footer; file sebenarnya dibuat server
export function hitungJumlahBaris(
  semua: Jabatan[],
  tampil: Jabatan[],
  opsi: OpsiExportJabatan,
): number {
  let baris: Jabatan[] = [];

  if (opsi.cakupan === "tampilan") {
    baris = tampil;
  } else if (opsi.cakupan === "semua") {
    baris = semua;
  } else if (opsi.cakupan === "perusahaan") {
    const dipilih = new Set(opsi.kdPerusahaan);
    baris = semua.filter((d) => dipilih.has(d.kd_perusahaan));
  } else if (opsi.kdAkar) {
    const ids = new Set(descendantIds(semua, opsi.kdAkar));
    if (opsi.sertakanAkar) ids.add(opsi.kdAkar);
    baris = semua.filter((d) => ids.has(d.kd_jabatan));
  }

  return opsi.sertakanNonaktif
    ? baris.length
    : baris.filter((d) => d.status === "AKTIF").length;
}

export function kurangPilihan(opsi: OpsiExportJabatan): boolean {
  return (
    (opsi.cakupan === "perusahaan" && opsi.kdPerusahaan.length === 0) ||
    (opsi.cakupan === "cabang" && !opsi.kdAkar)
  );
}

export function buatParamsExport(
  opsi: OpsiExportJabatan,
  tampil: Jabatan[],
  deskripsiTampilan: string,
): ExportJabatanParams {
  return {
    cakupan: opsi.cakupan,
    kd_jabatan:
      opsi.cakupan === "tampilan" ? tampil.map((d) => d.kd_jabatan) : undefined,
    kd_perusahaan:
      opsi.cakupan === "perusahaan" ? opsi.kdPerusahaan : undefined,
    kd_jabatan_akar: opsi.cakupan === "cabang" ? opsi.kdAkar : undefined,
    sertakan_akar: opsi.sertakanAkar,
    tampil_nonaktif: opsi.sertakanNonaktif,
    kolom_tambahan: opsi.kolomTambahan,
    bentuk: opsi.bentuk,
    label_filter: opsi.cakupan === "tampilan" ? deskripsiTampilan : undefined,
  };
}
