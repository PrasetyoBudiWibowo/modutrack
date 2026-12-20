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
};

export const LANGKAH: Langkah[] = [
  { no: 1, label: "Data umum", bagian: ["umum"] },
  { no: 2, label: "Profil & identitas", bagian: ["profil", "identitas"] },
  { no: 3, label: "Alamat", bagian: ["alamat"] },
  { no: 4, label: "Keluarga", bagian: ["keluarga"] },
  {
    no: 5,
    label: "Pendidikan & pengalaman",
    bagian: ["pendidikan", "pengalaman"],
  },
  { no: 6, label: "Rekening", bagian: ["rekening"] },
  {
    no: 7,
    label: "Kontrak & penempatan",
    bagian: ["kontrak", "penempatan", "atasan"],
  },
  { no: 8, label: "Tinjau & simpan", bagian: [] },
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

/** Nomor langkah tempat sebuah bagian diisi. */
export const langkahUntuk = (bagian: BagianDraft): number =>
  LANGKAH.find((l) => l.bagian.includes(bagian))?.no ?? 1;

const terisi = (baris: Isian | undefined): boolean =>
  !!baris &&
  Object.values(baris).some(
    (v) => v !== null && v !== "" && !(typeof v === "string" && v.trim() === ""),
  );

/** Jumlah baris yang benar-benar terisi pada bagian berulang (baris kosong tidak dihitung). */
export const jumlahBaris = (data: DraftData, bagian: BagianBerulang): number =>
  (data[bagian] ?? []).filter(terisi).length;

/** Apakah ada isian pada langkah ini? Dipakai untuk tanda centang di daftar langkah. */
export const langkahTerisi = (data: DraftData, no: number): boolean => {
  const langkah = LANGKAH.find((l) => l.no === no);

  if (!langkah) return false;

  return langkah.bagian.some((b) => {
    const isi = data[b];
    return Array.isArray(isi) ? isi.some(terisi) : terisi(isi);
  });
};
