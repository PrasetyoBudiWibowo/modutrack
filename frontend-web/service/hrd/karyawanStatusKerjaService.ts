import api from "@/service/api";
import type { StatusKerja } from "./karyawanService";

type Balasan<T> = { status: boolean; message: string; data: T };

export type StatusBisaDiubah = Exclude<StatusKerja, "KELUAR">;

export type IsianUbahStatus = {
  status_kerja: StatusBisaDiubah;
  tgl_mulai: string;
  tgl_selesai?: string;
  nomor_surat?: string;
  catatan?: string;
};

export type IsianKeluar = {
  tgl_hari_terakhir: string;
  kd_alasan_keluar: string;
  nomor_surat?: string;
  catatan?: string;
};

export type HasilUbahStatus = { kd_status_kerja: string; peringatan: string[] };

export type HasilKeluar = {
  kd_status_kerja: string;
  tgl_keluar: string;
  peringatan: string[];
};

export type HasilBatalStatus = {
  kd_status_kerja: string;
  dibuka_kembali: string | null;
  peringatan: string[];
};

const bersih = <T extends object>(isian: T) =>
  Object.fromEntries(Object.entries(isian).filter(([, v]) => v !== undefined && v !== ""));

export const ubahStatusKerja = async (kd: string, isian: IsianUbahStatus) => {
  const res = await api.post(`/karyawan/${kd}/status-kerja`, bersih(isian));
  return res.data as Balasan<HasilUbahStatus>;
};

export const karyawanKeluar = async (kd: string, isian: IsianKeluar) => {
  const res = await api.post(`/karyawan/${kd}/keluar`, bersih(isian));
  return res.data as Balasan<HasilKeluar>;
};

export const batalkanStatusKerja = async (kdStatus: string, alasan: string) => {
  const res = await api.post(`/karyawan/status-kerja/${kdStatus}/batalkan`, { alasan });
  return res.data as Balasan<HasilBatalStatus>;
};
