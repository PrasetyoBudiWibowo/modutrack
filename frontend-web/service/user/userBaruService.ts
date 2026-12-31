import api from "@/service/api";
import type { BasisPermintaan } from "@/service/user/userPermintaanService";

export type AsalAkun = "KARYAWAN" | "MANUAL";

export type UserBaruInput = {
  asal_akun: AsalAkun;
  kd_karyawan: string;
  user_name: string;
  level_user_id: string;
  email: string;
  password: string;
};

export type UserBaruInputErrors = {
  [K in keyof UserBaruInput | "bukti"]?: string;
};

export type UserBaruHasil = {
  user_name: string;
  password_sementara: string | null;
  wajib_ganti_password: boolean;
};

export type KaryawanTersedia = {
  kd_karyawan: string;
  nomor_induk: string;
  nama_lengkap: string;
  status_kerja: string | null;
  saran_user_name: string;
};

export const createUserBaru = async (
  data: UserBaruInput,
  bukti: File | null,
  basis: BasisPermintaan = "user-management",
) => {
  const form = new FormData();
  form.append("asal_akun", data.asal_akun);
  form.append("user_name", data.user_name);
  form.append("level_user_id", data.level_user_id);

  if (data.asal_akun === "KARYAWAN") form.append("kd_karyawan", data.kd_karyawan);

  if (bukti) form.append("bukti", bukti);

  if (data.email) form.append("email", data.email);
  if (data.password) form.append("password", data.password);

  const res = await api.post(`/${basis}/buat`, form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};

export const getKaryawanTersedia = async (basis: BasisPermintaan = "user-management") => {
  const res = await api.get(`/${basis}/karyawan-tersedia`);
  return res.data;
};

/** Daftar level user untuk formulir tambah user (super admin lewat user-management, HRD lewat akun). */
export const getLevelAkun = async (basis: BasisPermintaan = "user-management") => {
  const res = await api.get(`/${basis}/levels`);
  return res.data;
};

export const bukaBuktiUser = async (kd_user: string) => {
  const jendela = window.open("", "_blank");

  try {
    const res = await api.get("/user-management/bukti", {
      params: { kd_user },
      responseType: "blob",
    });

    const url = URL.createObjectURL(new Blob([res.data], { type: "application/pdf" }));

    if (jendela) {
      jendela.location.href = url;
    } else {
      window.open(url, "_blank");
    }

    setTimeout(() => URL.revokeObjectURL(url), 60_000);
  } catch (error) {
    jendela?.close();
    throw error;
  }
};
