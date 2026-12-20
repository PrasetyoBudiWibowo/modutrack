import api from "@/service/api";

export type ItemJumlah = { nama: string; jumlah: number };

export type PerPerusahaan = ItemJumlah & {
  kd_perusahaan: string | null;
  singkatan: string | null;
};

export type KontrakBerakhir = {
  kd_karyawan: string;
  nomor_induk: string;
  nama_lengkap: string;
  perusahaan: string | null;
  jenis_kontrak: string | null;
  tgl_akhir_kontrak: string;
  sisa_hari: number;
};

export type OpsiPerusahaan = {
  kd_perusahaan: string;
  nama: string;
  singkatan: string | null;
};

export type RingkasanDashboardHrd = {
  total: number;
  per_perusahaan: PerPerusahaan[];
  jenis_kelamin: (ItemJumlah & { kode: string })[];
  per_divisi: (ItemJumlah & { kd_divisi: string | null })[];
  jenis_kontrak: (ItemJumlah & { kode: string | null })[];
  kontrak_berakhir: {
    hari: number;
    jumlah: number;
    daftar: KontrakBerakhir[];
  };
  opsi_perusahaan: OpsiPerusahaan[];
};

export type MasukPerBulan = {
  tahun: number;
  tahun_tersedia: number[];
  total: number;
  bulan: { bulan: number; nama: string; jumlah: number }[];
};

type Balasan<T> = { status: boolean; message: string; data: T };

const params = (p: Record<string, string | number | null | undefined>) =>
  Object.fromEntries(
    Object.entries(p).filter(([, v]) => v !== "" && v !== null && v !== undefined),
  );

export const getRingkasanDashboardHrd = async (kdPerusahaan?: string) => {
  const res = await api.get("/dashboard/hrd/ringkasan", {
    params: params({ kd_perusahaan: kdPerusahaan }),
  });
  return res.data as Balasan<RingkasanDashboardHrd>;
};

export const getMasukDashboardHrd = async (kdPerusahaan?: string, tahun?: number) => {
  const res = await api.get("/dashboard/hrd/masuk", {
    params: params({ kd_perusahaan: kdPerusahaan, tahun }),
  });
  return res.data as Balasan<MasukPerBulan>;
};
