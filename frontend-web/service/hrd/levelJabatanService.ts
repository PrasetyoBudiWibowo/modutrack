import api from "@/service/api";

export type LevelJabatan = {
  kd_level_jabatan: string;
  kode: string;
  nama: string;
  urutan: number;
  keterangan: string | null;
  status: "AKTIF" | "TIDAK";
};

export type LevelJabatanInput = {
  kode: string;
  nama: string;
  urutan: string;
  keterangan: string;
};

export type LevelJabatanInputErrors = Partial<
  Record<keyof LevelJabatanInput, string>
>;

export const getLevelJabatan = async () => {
  const res = await api.get("/level-jabatan");
  return res.data;
};

export const createLevelJabatan = async (data: LevelJabatanInput) => {
  const res = await api.post("/level-jabatan/create", data);
  return res.data;
};

export const updateLevelJabatan = async (
  kd: string,
  data: LevelJabatanInput,
) => {
  const res = await api.put(`/level-jabatan/${kd}`, data);
  return res.data;
};

export const toggleLevelJabatan = async (kd: string) => {
  const res = await api.patch(`/level-jabatan/${kd}/toggle-status`);
  return res.data;
};
