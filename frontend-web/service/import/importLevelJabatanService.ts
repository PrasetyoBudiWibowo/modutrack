import api from "@/service/api";

export type BarisImportLevelJabatan = {
  baris: number;
  kode: string;
  nama: string;
  urutan: string;
  keterangan: string;
  valid: boolean;
  pesan: string[];
};

export type HasilPreviewLevelJabatan = {
  total: number;
  valid: number;
  invalid: number;
  rows: BarisImportLevelJabatan[];
};

export const downloadTemplateImportLevelJabatan = async (): Promise<Blob> => {
  const res = await api.get("/import/level-jabatan/template", {
    responseType: "blob",
  });
  return res.data;
};

export const previewImportLevelJabatan = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/level-jabatan/preview", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};

export const commitImportLevelJabatan = async (file: File) => {
  const form = new FormData();
  form.append("file", file);

  const res = await api.post("/import/level-jabatan/commit", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return res.data;
};
