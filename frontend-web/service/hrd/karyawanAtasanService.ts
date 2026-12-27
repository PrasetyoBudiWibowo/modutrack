import api from "@/service/api";

type Balasan<T> = { status: boolean; message: string; data: T };

export type CalonAtasan = {
  kd_karyawan: string;
  nomor_induk: string;
  nama_lengkap: string;
  jabatan?: string | null;
};

export type IsianAtasan = {
  kd_atasan: string;
  tgl_mulai: string;
  sumber: "USULAN_POHON" | "MANUAL";
  alasan?: string;
};

const bersih = <T extends object>(isian: T) =>
  Object.fromEntries(Object.entries(isian).filter(([, v]) => v !== undefined && v !== ""));

export const getUsulanAtasan = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/atasan/usulan`);
  return res.data as Balasan<CalonAtasan[]>;
};

export const cariAtasan = async (kd: string, cari: string) => {
  const res = await api.get(`/karyawan/${kd}/atasan/cari`, { params: { cari } });
  return res.data as Balasan<CalonAtasan[]>;
};

export const tetapkanAtasan = async (kd: string, isian: IsianAtasan) => {
  const res = await api.post(`/karyawan/${kd}/atasan`, bersih(isian));
  return res.data as Balasan<{ kd_karyawan_atasan: string }>;
};

export const tutupAtasan = async (kdAtasan: string, tglSelesai: string, alasan?: string) => {
  const res = await api.post(
    `/karyawan/atasan/${kdAtasan}/tutup`,
    bersih({ tgl_selesai: tglSelesai, alasan }),
  );
  return res.data as Balasan<{ kd_karyawan_atasan: string }>;
};

export const batalkanAtasan = async (kdAtasan: string, alasan: string) => {
  const res = await api.post(`/karyawan/atasan/${kdAtasan}/batalkan`, { alasan });
  return res.data as Balasan<{ kd_karyawan_atasan: string; dibuka_kembali: string | null }>;
};
