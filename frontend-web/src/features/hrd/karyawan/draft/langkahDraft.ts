import type {
  BagianBerulang,
  BagianDraft,
  DraftData,
  Isian,
} from "@/service/hrd/karyawanDraftService";

export type Langkah = {
  no: number;
  label: string;
  bagian: BagianDraft[];
  kunci?: "foto";
};

export const LANGKAH: Langkah[] = [
  { no: 1, label: "Foto karyawan", bagian: [], kunci: "foto" },
  { no: 2, label: "Data umum", bagian: ["umum"] },
  { no: 3, label: "Profil & identitas", bagian: ["profil", "identitas"] },
  { no: 4, label: "Alamat", bagian: ["alamat"] },
  { no: 5, label: "Keluarga", bagian: ["keluarga"] },
  { no: 6, label: "Pendidikan & pengalaman", bagian: ["pendidikan", "pengalaman"] },
  { no: 7, label: "Rekening", bagian: ["rekening"] },
  { no: 8, label: "Kontrak & penempatan", bagian: ["kontrak", "penempatan"] },
  { no: 9, label: "Tinjau & simpan", bagian: [] },
];

export const LANGKAH_TERAKHIR = LANGKAH.length;

export const NAMA_BAGIAN: Record<BagianDraft, string> = {
  umum: "Data karyawan",
  profil: "Profil",
  identitas: "Identitas",
  alamat: "Alamat",
  keluarga: "Data keluarga",
  rekening: "Rekening",
  pendidikan: "Pendidikan",
  pengalaman: "Pengalaman kerja",
  kontrak: "Kontrak",
  penempatan: "Penempatan",
  atasan: "Atasan",
};

export const langkahUntuk = (bagian: BagianDraft): number =>
  LANGKAH.find((l) => l.bagian.includes(bagian))?.no ?? 2;

const terisi = (baris: Isian | undefined): boolean =>
  !!baris &&
  Object.values(baris).some(
    (v) => v !== null && v !== "" && !(typeof v === "string" && v.trim() === ""),
  );

export const jumlahBaris = (data: DraftData, bagian: BagianBerulang): number =>
  (data[bagian] ?? []).filter(terisi).length;

export const langkahTerisi = (data: DraftData, no: number): boolean => {
  const langkah = LANGKAH.find((l) => l.no === no);

  if (!langkah) return false;

  return langkah.bagian.some((b) => {
    const isi = data[b];
    return Array.isArray(isi) ? isi.some(terisi) : terisi(isi);
  });
};
