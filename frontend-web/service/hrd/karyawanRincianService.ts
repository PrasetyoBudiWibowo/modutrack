import api from "@/service/api";

type Balasan<T> = { status: boolean; message: string; data: T };

export type BagianRincian = "alamat" | "keluarga" | "rekening" | "pendidikan" | "pengalaman";

export type Muatan = Record<string, string | null>;

export const ubahDataUmum = async (kd: string, data: Muatan) => {
  const res = await api.put(`/karyawan/${kd}`, data);
  return res.data as Balasan<{ kd_karyawan: string }>;
};

export const ubahProfil = async (kd: string, data: Muatan) => {
  const res = await api.put(`/karyawan/${kd}/profil`, data);
  return res.data as Balasan<{ kd_karyawan: string }>;
};

export const ubahIdentitas = async (kd: string, data: Muatan) => {
  const res = await api.put(`/karyawan/${kd}/identitas`, data);
  return res.data as Balasan<{ kd_karyawan: string }>;
};

export const tambahRincian = async (bagian: BagianRincian, kd: string, data: Muatan) => {
  const res = await api.post(`/karyawan/${kd}/${bagian}`, data);
  return res.data as Balasan<Record<string, string>>;
};

export const ubahRincian = async (bagian: BagianRincian, kdBaris: string, data: Muatan) => {
  const res = await api.put(`/karyawan/${bagian}/${kdBaris}`, data);
  return res.data as Balasan<Record<string, string>>;
};

export const hapusRincian = async (bagian: BagianRincian, kdBaris: string, alasan: string) => {
  const res = await api.post(`/karyawan/${bagian}/${kdBaris}/nonaktifkan`, { alasan });
  return res.data as Balasan<Record<string, string>>;
};
