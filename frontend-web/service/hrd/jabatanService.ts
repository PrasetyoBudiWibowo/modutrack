import api from "@/service/api";

export type Jabatan = {
  kd_jabatan: string;
  kd_perusahaan: string;
  kd_level_jabatan: string;
  kd_induk: string | null;
  kd_divisi: string | null;
  kd_departemen: string | null;
  kode: string;
  nama_jabatan: string;
  keterangan: string | null;
  status: "AKTIF" | "TIDAK";
  kode_cabang: string | null;
  nama_perusahaan: string | null;
  kode_level: string | null;
  nama_level: string | null;
  urutan_level: number | null;
  nama_induk: string | null;
  nama_divisi: string | null;
  nama_departemen: string | null;
  jumlah_bawahan: number;
  jumlah_bawahan_aktif: number;
};

export type OpsiPerusahaan = {
  kd_perusahaan: string;
  kode_cabang: string;
  nama: string;
};

export type OpsiLevel = {
  kd_level_jabatan: string;
  kode: string;
  nama: string;
  urutan: number;
};

export type OpsiDivisiJabatan = {
  kd_divisi: string;
  kd_perusahaan: string;
  nama_divisi: string;
};

export type OpsiDepartemenJabatan = {
  kd_departemen: string;
  kd_perusahaan: string;
  kd_divisi: string | null;
  nama_departemen: string;
  nama_divisi: string | null;
};

export type OpsiStrukturJabatan = {
  divisi: OpsiDivisiJabatan[];
  departemen: OpsiDepartemenJabatan[];
};

export type JabatanInput = {
  kd_perusahaan: string;
  kd_level_jabatan: string;
  kd_induk: string;
  kd_divisi: string;
  kd_departemen: string;
  kode: string;
  nama_jabatan: string;
  keterangan: string;
};

export type JabatanInputErrors = {
  [K in keyof JabatanInput]?: string;
};

export type JabatanUpdateInput = {
  kd_level_jabatan: string;
  kd_divisi: string;
  kd_departemen: string;
  kode: string;
  nama_jabatan: string;
  keterangan: string;
  tgl_berlaku: string;
  alasan: string;
};

export type JabatanIndukInput = {
  kd_induk: string;
  tgl_berlaku: string;
  alasan: string;
};

export type JabatanStatusInput = {
  tgl_berlaku: string;
  alasan: string;
};

export type RiwayatJabatan = {
  jenis_kode: string | null;
  jenis_nama: string | null;
  nama_lama: Record<string, unknown> | null;
  nama_baru: Record<string, unknown> | null;
  tgl_berlaku: string;
  alasan: string | null;
  dicatat_oleh: string;
  dicatat_pada: string;
};

export const getAllJabatan = async () => {
  const res = await api.get("/jabatan");
  return res.data;
};

export const getOpsiPerusahaanJabatan = async () => {
  const res = await api.get("/jabatan/opsi/perusahaan");
  return res.data;
};

export const getOpsiLevelJabatan = async () => {
  const res = await api.get("/jabatan/opsi/level");
  return res.data;
};

export const getOpsiDepartemenJabatan = async (kd_perusahaan: string) => {
  const res = await api.get("/jabatan/opsi/departemen", {
    params: { kd_perusahaan },
  });
  return res.data;
};

export const getRiwayatJabatan = async (kd_jabatan: string) => {
  const res = await api.get(`/jabatan/${kd_jabatan}/riwayat`);
  return res.data;
};

export const createJabatan = async (data: JabatanInput) => {
  const res = await api.post("/jabatan/create", data);
  return res.data;
};

export const updateJabatan = async (kd_jabatan: string, data: JabatanUpdateInput) => {
  const res = await api.put(`/jabatan/${kd_jabatan}`, data);
  return res.data;
};

export const updateIndukJabatan = async (kd_jabatan: string, data: JabatanIndukInput) => {
  const res = await api.patch(`/jabatan/${kd_jabatan}/induk`, data);
  return res.data;
};

export const toggleStatusJabatan = async (kd_jabatan: string, data: JabatanStatusInput) => {
  const res = await api.patch(`/jabatan/${kd_jabatan}/toggle-status`, data);
  return res.data;
};
