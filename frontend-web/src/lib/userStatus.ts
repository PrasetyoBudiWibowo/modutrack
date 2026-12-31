import type { ManagedUser } from "@/service/user/userManagementService";

export type UserState = "AKTIF" | "NONAKTIF" | "SUSPEND" | "DIBLOKIR" | "MENUNGGU" | "DITOLAK";

export const getUserState = (u: ManagedUser): UserState => {
  if (u.status_user === "MENUNGGU") return "MENUNGGU";
  if (u.status_user === "DITOLAK") return "DITOLAK";

  if (u.blokir === "YA") {
    return u.blokir_aktif?.jenis === "SEMENTARA" ? "SUSPEND" : "DIBLOKIR";
  }
  return u.status_user === "ACTIVE" ? "AKTIF" : "NONAKTIF";
};

export const formatDateTime = (iso: string | null): string =>
  iso
    ? new Date(iso).toLocaleString("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
      })
    : "-";

/** Tanggal TTTT-BB-HH (waktu setempat), digeser sejumlah hari dari hari ini. */
export const tanggalISO = (tambahHari = 0): string => {
  const d = new Date();
  d.setDate(d.getDate() + tambahHari);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
};

export const formatTanggal = (tgl: string | null): string =>
  tgl
    ? new Date(`${tgl.slice(0, 10)}T00:00:00`).toLocaleDateString("id-ID", {
        dateStyle: "medium",
      })
    : "-";

/** Selisih hari dari hari ini ke tanggal (negatif = sudah lewat). Null bila tanpa batas. */
export const sisaHari = (tgl: string | null): number | null => {
  if (!tgl) return null;

  const [y, m, d] = tgl.slice(0, 10).split("-").map(Number);
  const target = new Date(y, m - 1, d).getTime();
  const sekarang = new Date();
  const hariIni = new Date(
    sekarang.getFullYear(),
    sekarang.getMonth(),
    sekarang.getDate(),
  ).getTime();

  return Math.round((target - hariIni) / 86_400_000);
};
