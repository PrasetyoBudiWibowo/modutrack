import api from "@/service/api";

export type BarisImportJabatan = {
  baris: number;
  nama_perusahaan: string;
  kode: string;
  nama_jabatan: string;
  kode_level: string;
  kode_atasan: string;
  keterangan: string;
  valid: boolean;
  pesan: string[];
  peringatan: string[];
};

export type HasilPreviewJabatan = {
  total: number;
  valid: number;
  invalid: number;
  peringatan: number;
  rows: BarisImportJabatan[];
};

export const downloadTemplateImportJabatan = async (): Promise<Blob> => {
  const res = await api.get("/import/jabatan/template", {
    responseType: "blob",
  });
  return res.data;
};

export const previewImportJabatan = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/jabatan/preview", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};

export const commitImportJabatan = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/jabatan/commit", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};
