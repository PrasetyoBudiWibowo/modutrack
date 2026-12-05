import api from "@/service/api";

export type KelompokPengaturanKeamanan = "LOGIN" | "SESI" | "SANDI";

export type PengaturanKeamananItem = {
  kunci: string;
  nilai: string;
  tipe: "ANGKA" | "YA_TIDAK";
  nilai_min: number | null;
  nilai_maks: number | null;
  kelompok: KelompokPengaturanKeamanan;
  judul: string;
  keterangan: string | null;
};

export type HasilUpdatePengaturanKeamanan = {
  jumlah_berubah: number;
  riwayat_password_dihapus: number;
};

export type RiwayatPengaturanKeamananItem = {
  id_riwayat: number;
  kunci: string;
  judul: string;
  tipe: "ANGKA" | "YA_TIDAK";
  nilai_lama: string;
  nilai_baru: string;
  tgl_input: string;
  waktu_input: string;
  user_input: string;
  alamat_device: string | null;
  device: string | null;
};

export type ModeHitungUlangKadaluarsa = "DARI_HARI_INI" | "DARI_TGL_GANTI";

export type PratinjauHitungUlangKadaluarsa = {
  mode: ModeHitungUlangKadaluarsa;
  batas_hari: number;
  jumlah_user: number;
  jumlah_langsung_kadaluarsa: number;
};

export const getDaftarPengaturanKeamanan = async () => {
  const res = await api.get("/pengaturan-keamanan");
  return res.data;
};

export const updatePengaturanKeamanan = async (
  pengaturan: Record<string, string>,
) => {
  const res = await api.put("/pengaturan-keamanan", { pengaturan });
  return res.data;
};

export const getRiwayatPengaturanKeamanan = async (kunci?: string) => {
  const res = await api.get("/pengaturan-keamanan/riwayat", {
    params: kunci ? { kunci } : undefined,
  });
  return res.data;
};

export const getPratinjauHitungUlangKadaluarsa = async (
  mode: ModeHitungUlangKadaluarsa,
) => {
  const res = await api.get("/pengaturan-keamanan/hitung-ulang-kadaluarsa", {
    params: { mode },
  });
  return res.data;
};

export const updateHitungUlangKadaluarsa = async (
  mode: ModeHitungUlangKadaluarsa,
) => {
  const res = await api.post("/pengaturan-keamanan/hitung-ulang-kadaluarsa", {
    mode,
  });
  return res.data;
};
