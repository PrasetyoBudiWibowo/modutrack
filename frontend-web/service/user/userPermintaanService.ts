import api from "@/service/api";

export type StatusPermintaan = "MENUNGGU" | "DISETUJUI" | "DITOLAK";

export type BasisPermintaan = "user-management" | "akun";

export type PermintaanAkun = {
  kd_permintaan: string;
  kd_user: string;
  user_name: string;
  email: string | null;
  level_user: string | null;
  perusahaan: string | null;
  penanggung_jawab: { nama_lengkap: string; nomor_induk: string } | null;
  alasan: string;
  masa_berlaku_hari: number;
  status: StatusPermintaan;
  status_user: string;
  berlaku_sampai: string | null;
  dibuat_oleh: string | null;
  tgl_input: string;
  waktu_input: string;
  diputuskan_oleh: string | null;
  tgl_putusan: string | null;
  catatan_putusan: string | null;
  punya_bukti: boolean;
  bisa_diputuskan: boolean;
};

export type PermintaanInput = {
  user_name: string;
  level_user_id: string;
  kd_perusahaan: string;
  kd_karyawan_penanggung_jawab: string;
  alasan: string;
  masa_berlaku_hari: string;
};

export type PermintaanInputErrors = {
  [K in keyof PermintaanInput | "bukti"]?: string;
};

export type OpsiPermintaan = {
  perusahaan: { kd_perusahaan: string; nama: string }[];
  karyawan: { kd_karyawan: string; nomor_induk: string; nama_lengkap: string }[];
};

export type PermintaanTerkirim = {
  kd_permintaan: string;
  user_name: string;
  status: StatusPermintaan;
};

export type PersetujuanHasil = {
  user_name: string;
  password_sementara: string;
  berlaku_sampai: string;
};

export const buatPermintaan = async (
  data: PermintaanInput,
  bukti: File,
  basis: BasisPermintaan = "user-management",
) => {
  const form = new FormData();
  form.append("user_name", data.user_name);
  form.append("level_user_id", data.level_user_id);
  form.append("kd_perusahaan", data.kd_perusahaan);
  form.append("kd_karyawan_penanggung_jawab", data.kd_karyawan_penanggung_jawab);
  form.append("alasan", data.alasan);
  form.append("masa_berlaku_hari", data.masa_berlaku_hari);
  form.append("bukti", bukti);

  const res = await api.post(`/${basis}/permintaan`, form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};

export const getOpsiPermintaan = async (basis: BasisPermintaan = "user-management") => {
  const res = await api.get(`/${basis}/permintaan/opsi`);
  return res.data;
};

export const getPermintaan = async (basis: BasisPermintaan = "user-management") => {
  const res = await api.get(`/${basis}/permintaan`);
  return res.data;
};

// Hanya super admin (grup user-management)
export const setujuiPermintaan = async (kd_permintaan: string) => {
  const res = await api.post("/user-management/permintaan/setujui", { kd_permintaan });
  return res.data;
};

export const tolakPermintaan = async (kd_permintaan: string, catatan: string) => {
  const res = await api.post("/user-management/permintaan/tolak", { kd_permintaan, catatan });
  return res.data;
};

export const perpanjangAkun = async (kd_user: string, berlaku_sampai: string) => {
  const res = await api.post("/user-management/perpanjang", { kd_user, berlaku_sampai });
  return res.data;
};
