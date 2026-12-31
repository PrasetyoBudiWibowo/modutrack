import api from "@/service/api";

type Balasan<T> = { status: boolean; message: string; data: T };

export type JenisKoreksi = "kontrak" | "penempatan" | "atasan" | "status-kerja";

export type IsianKoreksi = {
  tgl_mulai?: string;
  tgl_selesai?: string | null;
  alasan: string;
};

export type HasilKoreksi = {
  tgl_mulai: string;
  tgl_selesai: string | null;
  peringatan: string[];
};

export const koreksiPeriode = async (jenis: JenisKoreksi, kd: string, isian: IsianKoreksi) => {
  const res = await api.post(`/karyawan/${jenis}/${kd}/koreksi`, isian);
  return res.data as Balasan<HasilKoreksi>;
};
