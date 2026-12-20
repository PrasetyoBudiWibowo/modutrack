import { ReactNode, useEffect, useRef } from "react";
import Swal from "sweetalert2";
import { Plus, Trash2 } from "lucide-react";
import type { Isian } from "@/service/hrd/karyawanDraftService";

/** Batas baris per bagian di server (draft). */
export const MAKS_BARIS = 50;

type Props = {
  /** Kata benda untuk judul tiap kartu dan tombol, mis. "Alamat" atau "Anggota keluarga". */
  nama: string;
  /** Penjelasan singkat di atas daftar. */
  keterangan?: string;
  baris: Isian[];
  onChange: (baris: Isian[]) => void;
  /** Baris baru; bawaan: kosong. */
  barisBaru?: () => Isian;
  /** Teks pendek pelengkap judul kartu, mis. jenis alamat atau nama. */
  ringkasan?: (baris: Isian, indeks: number) => string;
  /** Isi formulir satu baris. */
  renderBaris: (
    baris: Isian,
    ubah: (k: string, v: string | null) => void,
    ubahBanyak: (p: Isian) => void,
    indeks: number,
  ) => ReactNode;
  /** Pesan saat daftar kosong. */
  kosong?: string;
};

/**
 * Daftar baris yang bisa ditambah dan dihapus, dipakai bersama oleh alamat, keluarga,
 * pendidikan, pengalaman, dan rekening. Komponen ini hanya mengurus daftarnya;
 * isi tiap baris digambar oleh `renderBaris`.
 */
export default function DaftarBaris({
  nama,
  keterangan,
  baris,
  onChange,
  barisBaru,
  ringkasan,
  renderBaris,
  kosong,
}: Props) {
  const akhirRef = useRef<HTMLDivElement>(null);
  const barusDitambah = useRef(false);

  useEffect(() => {
    if (barusDitambah.current) {
      barusDitambah.current = false;
      akhirRef.current?.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  }, [baris.length]);

  const tambah = () => {
    if (baris.length >= MAKS_BARIS) return;

    barusDitambah.current = true;
    onChange([...baris, barisBaru ? barisBaru() : {}]);
  };

  const ubahBanyak = (indeks: number, p: Isian) =>
    onChange(baris.map((b, i) => (i === indeks ? { ...b, ...p } : b)));

  const hapus = async (indeks: number) => {
    const b = baris[indeks];
    const adaIsi = Object.values(b).some((v) => v !== null && v !== "");

    if (adaIsi) {
      const k = await Swal.fire({
        icon: "warning",
        title: `Hapus ${nama.toLowerCase()} #${indeks + 1}?`,
        text: "Isiannya akan dibuang dari draft ini.",
        showCancelButton: true,
        confirmButtonText: "Hapus",
        cancelButtonText: "Batal",
        confirmButtonColor: "#dc2626",
      });

      if (!k.isConfirmed) return;
    }

    onChange(baris.filter((_, i) => i !== indeks));
  };

  return (
    <div className="space-y-5">
      {keterangan && <p className="text-sm text-gray-500">{keterangan}</p>}

      {baris.length === 0 && (
        <div
          className="rounded-2xl border border-dashed border-gray-300 py-10 text-center text-sm
            text-gray-500"
        >
          {kosong ?? `Belum ada ${nama.toLowerCase()}.`}
        </div>
      )}

      {baris.map((b, i) => {
        const teks = ringkasan?.(b, i);

        return (
          <div key={i} className="rounded-2xl border border-gray-200 bg-gray-50/50 p-4">
            <div className="mb-4 flex items-center justify-between gap-3">
              <div className="text-sm font-semibold text-gray-700">
                {nama} #{i + 1}
                {teks && <span className="ml-2 font-normal text-gray-500">· {teks}</span>}
              </div>

              <button
                type="button"
                onClick={() => hapus(i)}
                title={`Hapus ${nama.toLowerCase()} ini`}
                className="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-sm
                  text-gray-500 transition hover:bg-red-50 hover:text-red-600"
              >
                <Trash2 size={15} />
                <span>Hapus</span>
              </button>
            </div>

            {renderBaris(
              b,
              (k, v) => ubahBanyak(i, { [k]: v }),
              (p) => ubahBanyak(i, p),
              i,
            )}
          </div>
        );
      })}

      <div ref={akhirRef}>
        <button
          type="button"
          onClick={tambah}
          disabled={baris.length >= MAKS_BARIS}
          className="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2
            text-sm font-medium text-gray-700 transition hover:bg-gray-100
            disabled:cursor-not-allowed disabled:opacity-50"
        >
          <Plus size={16} />
          <span>Tambah {nama.toLowerCase()}</span>
        </button>

        {baris.length >= MAKS_BARIS && (
          <span className="ml-3 text-xs text-gray-500">Maksimal {MAKS_BARIS} baris.</span>
        )}
      </div>
    </div>
  );
}
