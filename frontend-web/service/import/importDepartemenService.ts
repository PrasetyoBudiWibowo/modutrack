import api from "@/service/api";

export type BarisImportDepartemen = {
  baris: number;
  nama_perusahaan: string;
  nama_divisi: string;
  nama_departemen: string;
  nama_induk: string;
  keterangan: string;
  valid: boolean;
  pesan: string[];
};

export type HasilPreviewDepartemen = {
  total: number;
  valid: number;
  invalid: number;
  rows: BarisImportDepartemen[];
};

export const downloadTemplateImportDepartemen = async (): Promise<Blob> => {
  const res = await api.get("/import/departemen/template", {
    responseType: "blob",
  });
  return res.data;
};

export const previewImportDepartemen = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/departemen/preview", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};

export const commitImportDepartemen = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/departemen/commit", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};
