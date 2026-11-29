import api from "@/service/api";

export type BarisImportDivisi = {
  baris: number;
  nama_perusahaan: string;
  kode: string;
  nama_divisi: string;
  kode_induk: string;
  keterangan: string;
  valid: boolean;
  pesan: string[];
};

export type HasilPreviewDivisi = {
  total: number;
  valid: number;
  invalid: number;
  rows: BarisImportDivisi[];
};

export const downloadTemplateImportDivisi = async (): Promise<Blob> => {
  const res = await api.get("/import/divisi/template", {
    responseType: "blob",
  });
  return res.data;
};

export const previewImportDivisi = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/divisi/preview", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};

export const commitImportDivisi = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/divisi/commit", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};
