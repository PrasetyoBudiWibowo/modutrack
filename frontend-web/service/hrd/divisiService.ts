import api from "@/service/api";

export type Divisi = {
  kd_divisi: string;
  kd_perusahaan: string;
  kd_induk: string | null;
  kode: string;
  nama_divisi: string;
  keterangan: string | null;
  status: "AKTIF" | "TIDAK";
  kode_cabang: string | null;
  nama_perusahaan: string | null;
  jumlah_anak: number;
};

export type OpsiPerusahaan = {
  kd_perusahaan: string;
  kode_cabang: string;
  nama: string;
};

export type DivisiInput = {
  kd_perusahaan: string;
  kd_induk: string;
  kode: string;
  nama_divisi: string;
  keterangan: string;
};

export type DivisiInputErrors = {
  [K in keyof DivisiInput]?: string;
};

export type DivisiUpdateInput = {
  kode: string;
  nama_divisi: string;
  keterangan: string;
  tgl_berlaku: string;
  alasan: string;
};

export type DivisiIndukInput = {
  kd_induk: string;
  tgl_berlaku: string;
  alasan: string;
};

export type DivisiStatusInput = {
  tgl_berlaku: string;
  alasan: string;
};

export type RiwayatDivisi = {
  jenis_kode: string | null;
  jenis_nama: string | null;
  nama_lama: Record<string, unknown> | null;
  nama_baru: Record<string, unknown> | null;
  tgl_berlaku: string;
  alasan: string | null;
  dicatat_oleh: string;
  dicatat_pada: string;
};

export const getAllDivisi = async () => {
  const res = await api.get("/divisi");
  return res.data;
};

export const getOpsiPerusahaan = async () => {
  const res = await api.get("/divisi/opsi/perusahaan");
  return res.data;
};

export const getRiwayatDivisi = async (kd_divisi: string) => {
  const res = await api.get(`/divisi/${kd_divisi}/riwayat`);
  return res.data;
};

export const createDivisi = async (data: DivisiInput) => {
  const res = await api.post("/divisi/create", data);
  return res.data;
};

export const updateDivisi = async (
  kd_divisi: string,
  data: DivisiUpdateInput,
) => {
  const res = await api.put(`/divisi/${kd_divisi}`, data);
  return res.data;
};

export const updateIndukDivisi = async (
  kd_divisi: string,
  data: DivisiIndukInput,
) => {
  const res = await api.patch(`/divisi/${kd_divisi}/induk`, data);
  return res.data;
};

export const toggleStatusDivisi = async (
  kd_divisi: string,
  data: DivisiStatusInput,
) => {
  const res = await api.patch(`/divisi/${kd_divisi}/toggle-status`, data);
  return res.data;
};
