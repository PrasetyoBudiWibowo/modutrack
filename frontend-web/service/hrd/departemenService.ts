import api from "@/service/api";

export type Departemen = {
  kd_departemen: string;
  kd_perusahaan: string;
  kd_divisi: string | null;
  kd_induk: string | null;
  kode: string;
  nama_departemen: string;
  keterangan: string | null;
  status: "AKTIF" | "TIDAK";
  kode_cabang: string | null;
  nama_perusahaan: string | null;
  kode_divisi: string | null;
  nama_divisi: string | null;
  jumlah_anak: number;
};

export type OpsiPerusahaan = {
  kd_perusahaan: string;
  kode_cabang: string;
  nama: string;
};

export type OpsiDivisi = {
  kd_divisi: string;
  kd_perusahaan: string;
  kd_induk: string | null;
  kode: string;
  nama_divisi: string;
  status: "AKTIF" | "TIDAK";
};

export type DepartemenInput = {
  kd_perusahaan: string;
  kd_divisi: string;
  kd_induk: string;
  kode: string;
  nama_departemen: string;
  keterangan: string;
};

export type DepartemenInputErrors = {
  [K in keyof DepartemenInput]?: string;
};

export type DepartemenUpdateInput = {
  kode: string;
  nama_departemen: string;
  keterangan: string;
  tgl_berlaku: string;
  alasan: string;
};

export type DepartemenIndukInput = {
  kd_induk: string;
  tgl_berlaku: string;
  alasan: string;
};

export type DepartemenDivisiInput = {
  kd_divisi: string;
  tgl_berlaku: string;
  alasan: string;
};

export type DepartemenStatusInput = {
  tgl_berlaku: string;
  alasan: string;
};

export type RiwayatDepartemen = {
  jenis_kode: string | null;
  jenis_nama: string | null;
  nama_lama: Record<string, unknown> | null;
  nama_baru: Record<string, unknown> | null;
  tgl_berlaku: string;
  alasan: string | null;
  dicatat_oleh: string;
  dicatat_pada: string;
};

export const getAllDepartemen = async () => {
  const res = await api.get("/departemen");
  return res.data;
};

export const getOpsiPerusahaan = async () => {
  const res = await api.get("/departemen/opsi/perusahaan");
  return res.data;
};

export const getOpsiDivisi = async () => {
  const res = await api.get("/departemen/opsi/divisi");
  return res.data;
};

export const getRiwayatDepartemen = async (kd_departemen: string) => {
  const res = await api.get(`/departemen/${kd_departemen}/riwayat`);
  return res.data;
};

export const createDepartemen = async (data: DepartemenInput) => {
  const res = await api.post("/departemen/create", data);
  return res.data;
};

export const updateDepartemen = async (
  kd_departemen: string,
  data: DepartemenUpdateInput,
) => {
  const res = await api.put(`/departemen/${kd_departemen}`, data);
  return res.data;
};

export const updateIndukDepartemen = async (
  kd_departemen: string,
  data: DepartemenIndukInput,
) => {
  const res = await api.patch(`/departemen/${kd_departemen}/induk`, data);
  return res.data;
};

export const updateDivisiDepartemen = async (
  kd_departemen: string,
  data: DepartemenDivisiInput,
) => {
  const res = await api.patch(`/departemen/${kd_departemen}/divisi`, data);
  return res.data;
};

export const toggleStatusDepartemen = async (
  kd_departemen: string,
  data: DepartemenStatusInput,
) => {
  const res = await api.patch(
    `/departemen/${kd_departemen}/toggle-status`,
    data,
  );
  return res.data;
};
