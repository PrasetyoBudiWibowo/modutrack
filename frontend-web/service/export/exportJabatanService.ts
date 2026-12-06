import api from "@/service/api";

export type CakupanExportJabatan =
  | "tampilan"
  | "semua"
  | "perusahaan"
  | "cabang";
export type BentukExportJabatan = "datar" | "per-perusahaan" | "pohon";

export interface ExportJabatanParams {
  cakupan: CakupanExportJabatan;
  kd_jabatan?: string[]; // dipakai jika cakupan = tampilan
  kd_perusahaan?: string[]; // dipakai jika cakupan = perusahaan
  kd_jabatan_akar?: string; // dipakai jika cakupan = cabang
  sertakan_akar: boolean;
  tampil_nonaktif: boolean;
  kolom_tambahan: boolean;
  bentuk: BentukExportJabatan;
  label_filter?: string;
}

// Respons error dari server berupa blob (karena responseType blob), jadi dibaca dulu
const bacaPesanError = async (error: unknown): Promise<Error | null> => {
  const data = (error as { response?: { data?: unknown } })?.response?.data;

  if (!(data instanceof Blob)) return null;

  try {
    const json = JSON.parse(await data.text());

    if (json?.message) return new Error(json.message);

    const pertama = json?.errors
      ? (Object.values(json.errors as Record<string, string[]>)[0]?.[0] ?? null)
      : null;

    return pertama ? new Error(pertama) : null;
  } catch {
    return null;
  }
};

const unduh = async (
  url: string,
  params: ExportJabatanParams,
): Promise<Blob> => {
  try {
    const res = await api.post(url, params, { responseType: "blob" });

    return res.data;
  } catch (error) {
    throw (await bacaPesanError(error)) ?? error;
  }
};

export const downloadExcelJabatan = (params: ExportJabatanParams) =>
  unduh("/export/jabatan/excel", params);

export const downloadPdfJabatan = (params: ExportJabatanParams) =>
  unduh("/export/jabatan/pdf", params);
