import api from "@/service/api";

export type OpsiWilayah = { id: string; nama: string };
export type LevelWilayah = "provinsi" | "kota" | "kecamatan" | "desa";

export type OpsiDataPribadi = {
  hubungan: { kd_hubungan: string; kode: string; nama: string }[];
  jenjang: { kd_jenjang: string; kode: string; nama: string }[];
  pekerjaan: { kd_pekerjaan: string; kode: string; nama: string }[];
  bank: { kd_bank: string; kode: string; nama: string }[];
};

type Balasan<T> = { status: boolean; message: string; data: T };

export const getOpsiDataPribadi = async () => {
  const res = await api.get("/karyawan/opsi/data-pribadi");
  return res.data as Balasan<OpsiDataPribadi>;
};

export const getOpsiWilayah = async (level: LevelWilayah, induk?: string) => {
  const res = await api.get("/karyawan/opsi/wilayah", {
    params: { level, induk: induk || undefined },
  });
  return res.data as Balasan<OpsiWilayah[]>;
};

export type YaTidak = "YA" | "TIDAK";

export type OpsiKontrakPenempatan = {
  perusahaan: { kd_perusahaan: string; nama: string }[];
  jenis_kontrak: {
    kd_jenis_kontrak: string;
    kode: string;
    nama: string;
    wajib_tanggal: YaTidak;
    wajib_dokumen: YaTidak;
  }[];
  jenis_penempatan: { kd_jenis_penempatan: string; kode: string; nama: string }[];
};

export type OpsiStruktur = {
  divisi: { kd_divisi: string; nama_divisi: string }[];
  departemen: { kd_departemen: string; kd_divisi: string | null; nama_departemen: string }[];
  jabatan: {
    kd_jabatan: string;
    nama_jabatan: string;
    kd_departemen: string | null;
    kd_divisi: string | null;
  }[];
};

export const getOpsiKontrakPenempatan = async () => {
  const res = await api.get("/karyawan/opsi");
  return res.data as Balasan<OpsiKontrakPenempatan>;
};

export const getOpsiStruktur = async (kdPerusahaan: string) => {
  const res = await api.get("/karyawan/opsi/struktur", { params: { kd_perusahaan: kdPerusahaan } });
  return res.data as Balasan<OpsiStruktur>;
};
