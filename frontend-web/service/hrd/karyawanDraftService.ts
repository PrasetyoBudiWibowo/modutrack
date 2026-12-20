import api from "@/service/api";

export type StatusDraft = "DRAFT" | "DISIMPAN" | "DIBUANG" | "KEDALUWARSA";

export type NilaiIsian = string | number | boolean | null;
export type Isian = Record<string, NilaiIsian>;

/** Bagian yang hanya punya satu isian. */
export type BagianTunggal =
  | "umum"
  | "profil"
  | "identitas"
  | "kontrak"
  | "penempatan"
  | "atasan";

/** Bagian yang berupa daftar baris (boleh lebih dari satu). */
export type BagianBerulang =
  | "alamat"
  | "keluarga"
  | "rekening"
  | "pendidikan"
  | "pengalaman";

export type BagianDraft = BagianTunggal | BagianBerulang;

export type DraftData = Partial<Record<BagianTunggal, Isian>> &
  Partial<Record<BagianBerulang, Isian[]>>;

export type DraftRingkas = {
  kd_draft: string;
  judul: string | null;
  langkah_terakhir: number;
  versi: number;
  status: StatusDraft;
  kd_karyawan: string | null;
  tgl_ubah: string;
  waktu_ubah: string;
  kedaluwarsa_pada: string | null;
};

export type DraftDetail = DraftRingkas & { data: DraftData | null };

/** Letak galat saat Periksa/Simpan: bagian formulir dan nomor baris (mulai 0) bila berulang. */
export type LokasiGalat = { langkah: BagianDraft; indeks: number | null };

type Balasan<T> = { status: boolean; message: string; data: T };

export const getDraftKaryawan = async () => {
  const res = await api.get("/karyawan-draft");
  return res.data as Balasan<DraftRingkas[]>;
};

export const buatDraftKaryawan = async () => {
  const res = await api.post("/karyawan-draft");
  return res.data as Balasan<DraftRingkas>;
};

export const bukaDraftKaryawan = async (kd: string) => {
  const res = await api.get(`/karyawan-draft/${kd}`);
  return res.data as Balasan<DraftDetail>;
};

export const simpanDraftKaryawan = async (
  kd: string,
  isi: { data: DraftData; versi: number; langkah: number },
) => {
  const res = await api.put(`/karyawan-draft/${kd}`, isi);
  return res.data as Balasan<DraftRingkas>;
};

export const periksaDraftKaryawan = async (kd: string) => {
  const res = await api.post(`/karyawan-draft/${kd}/periksa`);
  return res.data as Balasan<{ peringatan: string[] }>;
};

export const simpanFinalDraftKaryawan = async (kd: string, versi: number) => {
  const res = await api.post(`/karyawan-draft/${kd}/simpan`, { versi });
  return res.data as Balasan<{
    kd_karyawan: string;
    kd_draft: string;
    peringatan: string[];
  }>;
};

export const buangDraftKaryawan = async (kd: string) => {
  const res = await api.post(`/karyawan-draft/${kd}/buang`);
  return res.data as Balasan<{ kd_draft: string }>;
};

/**
 * Draft untuk dikerjakan: memakai draft kosong yang belum pernah disimpan bila ada
 * (supaya klik "Tambah" berkali-kali tidak menumpuk draft kosong), kalau tidak membuat baru.
 */
export const siapkanDraftBaru = async (): Promise<string> => {
  const daftar = await getDraftKaryawan();
  const kosong = daftar.data.find((d) => d.versi === 1);

  if (kosong) return kosong.kd_draft;

  const baru = await buatDraftKaryawan();
  return baru.data.kd_draft;
};
