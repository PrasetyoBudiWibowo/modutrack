import axios from "axios";
import api from "@/service/api";

export type BarisImportKaryawan = {
  baris: number;
  nomor_induk: string | null;
  nama_lengkap: string | null;
  kd_perusahaan: string | null;
  kd_jenis_kontrak: string | null;
  valid: boolean;
  pesan: string[];
  peringatan: string[];
  kd_karyawan: string | null;
};

export type HasilImportKaryawan = {
  total: number;
  valid: number;
  invalid: number;
  per_perusahaan: Record<string, number>;
  per_jenis_kontrak: Record<string, number>;
  rows: BarisImportKaryawan[];
};

type Balasan<T> = { status: boolean; message: string; data: T };

const KONFIGURASI = {
  headers: { "Content-Type": "multipart/form-data" },
  timeout: 300000,
};

const bentukForm = (file: File) => {
  const form = new FormData();
  form.append("file", file);
  return form;
};

export const periksaImportKaryawan = async (file: File) => {
  const res = await api.post("/import/karyawan/periksa", bentukForm(file), KONFIGURASI);
  return res.data as Balasan<HasilImportKaryawan>;
};

export const simpanImportKaryawan = async (file: File) => {
  const res = await api.post("/import/karyawan/simpan", bentukForm(file), KONFIGURASI);
  return res.data as Balasan<HasilImportKaryawan>;
};

/** Saat simpan ditolak karena ada baris bermasalah, server mengirim rinciannya di errors. */
export const hasilDariGalat = (error: unknown): HasilImportKaryawan | null => {
  if (!axios.isAxiosError(error)) return null;

  const rincian = error.response?.data?.errors;

  return rincian && Array.isArray(rincian.rows) ? (rincian as HasilImportKaryawan) : null;
};
