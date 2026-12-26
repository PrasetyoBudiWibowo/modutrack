import api from "@/service/api";

type Balasan<T> = { status: boolean; message: string; data: T };

export type HasilKontrak = {
  kd_kontrak: string;
  peringatan: string[];
};

export type IsianKontrakBaru = {
  kd_perusahaan: string;
  kd_jenis_kontrak: string;
  nomor_kontrak?: string;
  tgl_mulai?: string;
  tgl_selesai?: string;
  tgl_efektif?: string;
  keterangan?: string;
};

export type IsianPerpanjang = {
  kd_jenis_kontrak?: string;
  nomor_kontrak?: string;
  tgl_mulai?: string;
  tgl_selesai: string;
  keterangan?: string;
};

export type IsianAngkatTetap = {
  kd_jenis_kontrak: string;
  tgl_efektif: string;
  nomor_kontrak?: string;
  keterangan?: string;
};

export type SebabAkhir = "HABIS_MASA" | "DIPUTUS" | "MUTASI";

export type IsianAkhiri = {
  tgl_selesai: string;
  sebab_berakhir: SebabAkhir;
  alasan_berakhir?: string;
};

const bersih = <T extends object>(isian: T) =>
  Object.fromEntries(Object.entries(isian).filter(([, v]) => v !== undefined && v !== ""));

export const buatKontrak = async (kd: string, isian: IsianKontrakBaru) => {
  const res = await api.post(`/karyawan/${kd}/kontrak`, bersih(isian));
  return res.data as Balasan<HasilKontrak>;
};

export const perpanjangKontrak = async (kdKontrak: string, isian: IsianPerpanjang) => {
  const res = await api.post(`/karyawan/kontrak/${kdKontrak}/perpanjang`, bersih(isian));
  return res.data as Balasan<HasilKontrak>;
};

export const angkatTetap = async (kd: string, isian: IsianAngkatTetap) => {
  const res = await api.post(`/karyawan/${kd}/kontrak/angkat-tetap`, bersih(isian));
  return res.data as Balasan<HasilKontrak>;
};

export const akhiriKontrak = async (kdKontrak: string, isian: IsianAkhiri) => {
  const res = await api.post(`/karyawan/kontrak/${kdKontrak}/akhiri`, bersih(isian));
  return res.data as Balasan<{ kd_kontrak: string }>;
};

export const batalkanKontrak = async (kdKontrak: string, alasan: string) => {
  const res = await api.post(`/karyawan/kontrak/${kdKontrak}/batalkan`, { alasan });
  return res.data as Balasan<{ kd_kontrak: string; dibuka_kembali: string | null }>;
};
