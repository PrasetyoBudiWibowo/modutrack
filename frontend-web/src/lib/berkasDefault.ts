export type JenisBerkasDefault = "foto" | "pdf" | "gambar";

const DEFAULT_BERKAS: Record<JenisBerkasDefault, string> = {
  foto: "/default/foto-karyawan.svg",
  pdf: "/default/dokumen-pdf.svg",
  gambar: "/default/gambar-kosong.svg",
};

export const berkasDefault = (jenis: JenisBerkasDefault): string => DEFAULT_BERKAS[jenis];

export const urlBerkasAtauDefault = (
  url: string | null | undefined,
  jenis: JenisBerkasDefault,
): string => (url ? url : DEFAULT_BERKAS[jenis]);
