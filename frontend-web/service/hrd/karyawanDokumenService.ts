import api from "@/service/api";

type Balasan<T> = { status: boolean; message: string; data: T };
type YaTidak = "YA" | "TIDAK";

export type KategoriBerkas = {
  kd_kategori_berkas: string;
  kode: string;
  nama: string;
  keterangan: string | null;
  sensitivitas: "BIASA" | "SENSITIF" | "SANGAT_SENSITIF";
  punya_kedaluwarsa: YaTidak;
  boleh_banyak: YaTidak;
};

export type BerkasBaris = {
  kd_dokumen: string;
  kd_kategori_berkas: string;
  kategori_kode: string | null;
  kategori_nama: string | null;
  sensitivitas: "BIASA" | "SENSITIF" | "SANGAT_SENSITIF" | null;
  judul: string;
  nomor_dokumen: string | null;
  nama_file_asli: string;
  mime: string;
  jenis: "pdf" | "gambar";
  ukuran_byte: number;
  tgl_terbit: string | null;
  tgl_kedaluwarsa: string | null;
  versi: number;
  status: "AKTIF" | "DIGANTI" | "DIHAPUS";
  kd_kontrak: string | null;
  kd_penempatan: string | null;
  terkait: string | null;
  tgl_input: string;
  user_input: string;
  /** Tautan bertanda tangan yang berlaku sebentar. Ambil ulang daftar bila gagal dibuka. */
  url: string;
  url_kecil: string | null;
  url_unduh: string;
};

export type BatasBerkas = { gambar_kb: number; pdf_kb: number };

export type DaftarBerkas = {
  kategori: KategoriBerkas[];
  berkas: BerkasBaris[];
  batas: BatasBerkas;
};

export type IsianBerkas = {
  kd_kategori_berkas: string;
  judul?: string;
  nomor_dokumen?: string;
  tgl_terbit?: string;
  tgl_kedaluwarsa?: string;
  kd_kontrak?: string;
  kd_penempatan?: string;
  kd_dokumen_diganti?: string;
};

export const getBerkas = async (kd: string, semua = false) => {
  const res = await api.get(`/karyawan/${kd}/berkas`, { params: semua ? { semua: 1 } : {} });
  return res.data as Balasan<DaftarBerkas>;
};

export const unggahBerkas = async (
  kd: string,
  file: File,
  isian: IsianBerkas,
  onProgres?: (persen: number) => void,
) => {
  const form = new FormData();
  form.append("berkas", file);

  Object.entries(isian).forEach(([k, v]) => {
    if (v !== undefined && v !== "") form.append(k, v);
  });

  const res = await api.post(`/karyawan/${kd}/berkas`, form, {
    headers: { "Content-Type": "multipart/form-data" },
    onUploadProgress: (e: { loaded: number; total?: number }) => {
      if (onProgres && e.total) onProgres(Math.round((e.loaded / e.total) * 100));
    },
  });

  return res.data as Balasan<{ kd_dokumen: string; versi: number; menggantikan: string | null }>;
};

export const hapusBerkas = async (kd: string, kdDokumen: string, alasan: string) => {
  const res = await api.delete(`/karyawan/${kd}/berkas/${kdDokumen}`, { data: { alasan } });
  return res.data as Balasan<null>;
};

export const unggahFotoKaryawan = async (
  kd: string,
  file: File,
  onProgres?: (persen: number) => void,
) => {
  const form = new FormData();
  form.append("foto", file);

  const res = await api.post(`/karyawan/${kd}/foto`, form, {
    headers: { "Content-Type": "multipart/form-data" },
    onUploadProgress: (e: { loaded: number; total?: number }) => {
      if (onProgres && e.total) onProgres(Math.round((e.loaded / e.total) * 100));
    },
  });

  return res.data as Balasan<{ kd_dokumen: string; versi: number; menggantikan: string | null }>;
};

const TIPE_GAMBAR = ["image/jpeg", "image/png"];
const TIPE_PDF = "application/pdf";

// export const periksaFileBerkas = (file: File, batas: BatasBerkas): string | null => {
//   const pdf = file.type === TIPE_PDF;

//   if (!pdf && !TIPE_GAMBAR.includes(file.type)) return "Berkas harus berformat PDF, JPG, atau PNG";
//   if (file.size === 0) return "File kosong";

//   const maksKb = pdf ? batas.pdf_kb : batas.gambar_kb;

//   if (file.size > maksKb * 1024) {
//     return `${pdf ? "Ukuran PDF" : "Ukuran gambar"} maksimal ${maksKb >= 1024 ? `${Math.round((maksKb / 1024) * 10) / 10} MB` : `${maksKb} KB`}`;
//   }

//   return null;
// };

export const periksaFileBerkas = (file: File, batas: BatasBerkas): string | null => {
  if (file.type !== "application/pdf") return "Berkas harus berformat PDF";
  if (file.size === 0) return "File kosong";

  if (file.size > batas.pdf_kb * 1024) {
    const mb = Math.round((batas.pdf_kb / 1024) * 10) / 10;
    return `Ukuran PDF maksimal ${batas.pdf_kb >= 1024 ? `${mb} MB` : `${batas.pdf_kb} KB`}`;
  }

  return null;
};
