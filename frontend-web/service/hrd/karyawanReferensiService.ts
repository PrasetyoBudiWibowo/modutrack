import api from "@/service/api";

export type OpsiWilayah = { id: string; nama: string };
export type LevelWilayah = "provinsi" | "kota" | "kecamatan" | "desa";

export type OpsiDataPribadi = {
  hubungan: { kd_hubungan: string; kode: string; nama: string }[];
  jenjang: { kd_jenjang: string; kode: string; nama: string }[];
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
