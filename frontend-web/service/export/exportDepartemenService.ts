import api from "@/service/api";

export type FormatExportDepartemen = "terpisah" | "gabung";

export interface ExportDepartemenParams {
  kd_perusahaan: string;
  kd_divisi: string;
  tampil_nonaktif: boolean;
  format: FormatExportDepartemen;
}

const buatParams = (params: ExportDepartemenParams) => ({
  kd_perusahaan: params.kd_perusahaan || undefined,
  kd_divisi: params.kd_divisi || undefined,
  tampil_nonaktif: params.tampil_nonaktif ? 1 : 0,
  format: params.format,
});

export const downloadExcelDepartemen = async (
  params: ExportDepartemenParams,
): Promise<Blob> => {
  const res = await api.get("/export/departemen/excel", {
    params: buatParams(params),
    responseType: "blob",
  });
  return res.data;
};

export const downloadPdfDepartemen = async (
  params: ExportDepartemenParams,
): Promise<Blob> => {
  const res = await api.get("/export/departemen/pdf", {
    params: buatParams(params),
    responseType: "blob",
  });
  return res.data;
};
