import api from "@/service/api";

export type FormatExportDivisi = "terpisah" | "gabung";

export interface ExportDivisiParams {
  kd_perusahaan: string;
  tampil_nonaktif: boolean;
  format: FormatExportDivisi;
}

const buatParams = (params: ExportDivisiParams) => ({
  kd_perusahaan: params.kd_perusahaan || undefined,
  tampil_nonaktif: params.tampil_nonaktif ? 1 : 0,
  format: params.format,
});

export const downloadExcelDivisi = async (
  params: ExportDivisiParams,
): Promise<Blob> => {
  const res = await api.get("/export/divisi/excel", {
    params: buatParams(params),
    responseType: "blob",
  });
  return res.data;
};

export const downloadPdfDivisi = async (
  params: ExportDivisiParams,
): Promise<Blob> => {
  const res = await api.get("/export/divisi/pdf", {
    params: buatParams(params),
    responseType: "blob",
  });
  return res.data;
};
