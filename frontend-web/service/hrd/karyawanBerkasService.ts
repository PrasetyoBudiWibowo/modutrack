import api from "@/service/api";

export const FOTO_MAKS_BYTE = 5 * 1024 * 1024;
export const FOTO_TIPE = ["image/jpeg", "image/png"] as const;

export type FotoInfo = {
  nama_file_asli: string;
  mime: string;
  ukuran_byte: number;
  url: string;
  url_kecil: string;
};

type Balasan<T> = { status: boolean; message: string; data: T };

export const getFotoDraft = async (kd: string) => {
  const res = await api.get(`/karyawan-draft/${kd}/foto`);
  return res.data as Balasan<FotoInfo | null>;
};

export const unggahFotoDraft = async (
  kd: string,
  file: File,
  onProgres?: (persen: number) => void,
) => {
  const form = new FormData();
  form.append("foto", file);

  const res = await api.post(`/karyawan-draft/${kd}/foto`, form, {
    headers: { "Content-Type": "multipart/form-data" },
    onUploadProgress: (e: { loaded: number; total?: number }) => {
      if (onProgres && e.total) onProgres(Math.round((e.loaded / e.total) * 100));
    },
  });

  return res.data as Balasan<FotoInfo>;
};

export const hapusFotoDraft = async (kd: string) => {
  const res = await api.delete(`/karyawan-draft/${kd}/foto`);
  return res.data as Balasan<null>;
};

export const getFotoKaryawan = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/foto`);
  return res.data as Balasan<(FotoInfo & { kd_dokumen: string }) | null>;
};

export const periksaFileFoto = (file: File): string | null => {
  if (!(FOTO_TIPE as readonly string[]).includes(file.type)) {
    return "Foto harus berformat JPG atau PNG";
  }

  if (file.size > FOTO_MAKS_BYTE) {
    return "Ukuran foto maksimal 5 MB";
  }

  if (file.size === 0) {
    return "File foto kosong";
  }

  return null;
};

export const formatUkuran = (byte: number): string =>
  byte >= 1024 * 1024
    ? `${(byte / 1024 / 1024).toFixed(1)} MB`
    : `${Math.max(1, Math.round(byte / 1024))} KB`;
