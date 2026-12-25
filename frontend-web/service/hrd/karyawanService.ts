import api from "@/service/api";

export type StatusKerja = "AKTIF" | "CUTI_PANJANG" | "SKORSING" | "KELUAR";

export type KaryawanBaris = {
  kd_karyawan: string;
  nomor_induk: string;
  nama_lengkap: string;
  nama_panggilan: string | null;
  no_hp: string | null;
  status_kerja: StatusKerja | null;
  tgl_masuk_pertama: string | null;
  tgl_mulai_kontrak: string | null;
  tgl_akhir_kontrak: string | null;
  perusahaan: string | null;
  divisi: string | null;
  departemen: string | null;
  jabatan: string | null;
  atasan: string | null;
  jenis_kontrak: string | null;
  punya_akun: boolean;
  foto_url: string | null;
};

export type KaryawanFilter = {
  q?: string;
  kd_perusahaan?: string;
  status_kerja?: StatusKerja | "";
  kd_jenis_kontrak?: string;
  kontrak_berakhir_dalam?: number;
  page?: number;
  per_page?: number;
};

export type KaryawanHalaman = {
  data: KaryawanBaris[];
  total: number;
  page: number;
  per_page: number;
  last_page: number;
};

export type OpsiKaryawan = {
  perusahaan: { kd_perusahaan: string; nama: string }[];
  jenis_kontrak: {
    kd_jenis_kontrak: string;
    kode: string;
    nama: string;
    wajib_tanggal: "YA" | "TIDAK";
    wajib_dokumen: "YA" | "TIDAK";
  }[];
  jenis_penempatan: {
    kd_jenis_penempatan: string;
    kode: string;
    nama: string;
  }[];
  alasan_keluar: {
    kd_alasan_keluar: string;
    kode: string;
    nama: string;
    bisa_dipekerjakan_lagi: "YA" | "TIDAK";
  }[];
};

const bersihkan = (f: KaryawanFilter) =>
  Object.fromEntries(
    Object.entries(f).filter(([, v]) => v !== "" && v !== undefined && v !== null),
  );

export const getKaryawan = async (filter: KaryawanFilter) => {
  const res = await api.get("/karyawan", { params: bersihkan(filter) });
  return res.data as {
    status: boolean;
    message: string;
    data: KaryawanHalaman;
  };
};

export const getOpsiKaryawan = async () => {
  const res = await api.get("/karyawan/opsi");
  return res.data as { status: boolean; message: string; data: OpsiKaryawan };
};
