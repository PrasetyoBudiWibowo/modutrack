import api from "@/service/api";

type Balasan<T> = { status: boolean; message: string; data: T };

export type IsianPenempatan = {
  kd_perusahaan: string;
  kd_divisi?: string;
  kd_departemen?: string;
  kd_jabatan: string;
  kd_jenis_penempatan: string;
  tgl_mulai: string;
  tgl_selesai?: string;
  nomor_sk?: string;
  tgl_sk?: string;
  alasan?: string;
};

export type HasilPenempatan = {
  kd_penempatan: string;
  kd_penempatan_lama?: string;
  kd_penempatan_kembali?: string | null;
  peringatan: string[];
};

const bersih = <T extends object>(isian: T) =>
  Object.fromEntries(Object.entries(isian).filter(([, v]) => v !== undefined && v !== ""));

export const mutasiKaryawan = async (kd: string, isian: IsianPenempatan) => {
  const res = await api.post(`/karyawan/${kd}/penempatan/mutasi`, bersih(isian));
  return res.data as Balasan<HasilPenempatan>;
};

export const tempatkanTambahan = async (kd: string, isian: IsianPenempatan) => {
  const res = await api.post(`/karyawan/${kd}/penempatan`, bersih({ ...isian, sifat: "TAMBAHAN" }));
  return res.data as Balasan<HasilPenempatan>;
};

export const tutupPenempatan = async (
  kdPenempatan: string,
  tglSelesai: string,
  alasan?: string,
) => {
  const res = await api.post(
    `/karyawan/penempatan/${kdPenempatan}/tutup`,
    bersih({ tgl_selesai: tglSelesai, alasan }),
  );
  return res.data as Balasan<{ kd_penempatan: string }>;
};

export const batalkanPenempatan = async (kdPenempatan: string, alasan: string) => {
  const res = await api.post(`/karyawan/penempatan/${kdPenempatan}/batalkan`, { alasan });
  return res.data as Balasan<{
    kd_penempatan: string;
    dibuka_kembali: string | null;
    kembali_ikut_dibatalkan: boolean;
  }>;
};
