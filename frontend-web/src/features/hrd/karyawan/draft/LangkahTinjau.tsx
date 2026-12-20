import { useState } from "react";
import axios from "axios";
import Swal from "sweetalert2";
import { toast } from "sonner";
import { AlertCircle, CheckCircle2, LoaderCircle, ShieldCheck } from "lucide-react";
import {
  periksaDraftKaryawan,
  simpanFinalDraftKaryawan,
  type BagianBerulang,
  type DraftData,
  type LokasiGalat,
} from "@/service/hrd/karyawanDraftService";
import { formatTanggal } from "@/src/lib/format";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { jumlahBaris, langkahUntuk, NAMA_BAGIAN } from "./langkahDraft";

type Props = {
  kd: string;
  data: DraftData;
  simpanSekarang: () => Promise<boolean>;
  versi: () => number;
  akhiri: () => void;
  keLangkah: (no: number) => void;
  selesai: (kdKaryawan: string) => void;
};

type Hasil =
  | { jenis: "lolos"; peringatan: string[] }
  | { jenis: "gagal"; pesan: string; lokasi: LokasiGalat | null };

const BERULANG: BagianBerulang[] = ["alamat", "keluarga", "pendidikan", "pengalaman", "rekening"];

const lokasiDari = (error: unknown): LokasiGalat | null => {
  if (!axios.isAxiosError(error)) return null;

  const e = error.response?.data?.errors;

  return e && typeof e.langkah === "string" ? (e as LokasiGalat) : null;
};

export default function LangkahTinjau({
  kd,
  data,
  simpanSekarang,
  versi,
  akhiri,
  keLangkah,
  selesai,
}: Props) {
  const [bekerja, setBekerja] = useState<"periksa" | "simpan" | null>(null);
  const [hasil, setHasil] = useState<Hasil | null>(null);

  const umum = data.umum ?? {};
  const ada = (b: "kontrak" | "penempatan" | "profil" | "identitas") =>
    Object.values(data[b] ?? {}).some((v) => v !== null && v !== "");

  // Tanggal masuk pertama yang kosong diisi server dari kontrak awal
  const kontrak = data.kontrak ?? {};
  const masukOtomatis = [kontrak.tgl_bergabung, kontrak.tgl_mulai, kontrak.tgl_efektif].find(
    (v): v is string => typeof v === "string" && v !== "",
  );
  const masukPertama = umum.tgl_masuk_pertama
    ? formatTanggal(umum.tgl_masuk_pertama as string)
    : masukOtomatis
      ? `${formatTanggal(masukOtomatis)} (otomatis dari kontrak)`
      : "-";

  const gagal = (error: unknown, fallback: string) =>
    setHasil({
      jenis: "gagal",
      pesan: getErrorMessage(error, fallback),
      lokasi: lokasiDari(error),
    });

  const periksa = async () => {
    setBekerja("periksa");
    setHasil(null);

    try {
      if (!(await simpanSekarang())) {
        setHasil({
          jenis: "gagal",
          pesan: "Isian terakhir belum tersimpan ke server. Coba lagi sebentar lagi.",
          lokasi: null,
        });
        return;
      }

      const r = await periksaDraftKaryawan(kd);
      setHasil({ jenis: "lolos", peringatan: r.data.peringatan ?? [] });
    } catch (error) {
      gagal(error, "Pemeriksaan gagal");
    } finally {
      setBekerja(null);
    }
  };

  const simpan = async () => {
    const konfirmasi = await Swal.fire({
      icon: "question",
      title: "Simpan sebagai karyawan baru?",
      text: "Data akan dibuat sebagai karyawan. Draft ini tidak bisa diubah lagi setelahnya.",
      showCancelButton: true,
      confirmButtonText: "Simpan",
      cancelButtonText: "Batal",
    });

    if (!konfirmasi.isConfirmed) return;

    setBekerja("simpan");
    setHasil(null);

    try {
      if (!(await simpanSekarang())) {
        setHasil({
          jenis: "gagal",
          pesan: "Isian terakhir belum tersimpan ke server. Coba lagi sebentar lagi.",
          lokasi: null,
        });
        return;
      }

      const r = await simpanFinalDraftKaryawan(kd, versi());

      akhiri();
      toast.success("Karyawan berhasil disimpan");

      if (r.data.peringatan?.length) {
        await Swal.fire({
          icon: "info",
          title: "Karyawan tersimpan",
          html: `<ul style="text-align:left">${r.data.peringatan
            .map((p) => `<li>${p.replace(/</g, "&lt;")}</li>`)
            .join("")}</ul>`,
        });
      }

      selesai(r.data.kd_karyawan);
    } catch (error) {
      gagal(error, "Karyawan gagal disimpan");
    } finally {
      setBekerja(null);
    }
  };

  const baris = (label: string, nilai: string) => (
    <div
      key={label}
      className="flex justify-between gap-4 border-b border-gray-100 py-2 text-sm last:border-0"
    >
      <span className="text-gray-500">{label}</span>
      <span className="text-right font-medium text-gray-800">{nilai}</span>
    </div>
  );

  return (
    <div className="space-y-6">
      <div>
        <h2 className="text-lg font-semibold text-gray-800">Tinjau & simpan</h2>
        <p className="mt-1 text-sm text-gray-500">
          <strong>Periksa</strong> menjalankan semua aturan tanpa menyimpan apa pun.{" "}
          <strong>Simpan</strong> membuat karyawan, dan bila ada yang gagal, tidak ada data yang
          tersimpan.
        </p>
      </div>

      <div className="rounded-2xl border border-gray-200 bg-white p-4">
        {baris("Nomor induk", String(umum.nomor_induk || "-"))}
        {baris("Nama lengkap", String(umum.nama_lengkap || "-"))}
        {baris("Tanggal masuk pertama", masukPertama)}
        {baris("Profil", ada("profil") ? "Terisi" : "Belum diisi")}
        {baris("Identitas", ada("identitas") ? "Terisi" : "Belum diisi")}
        {BERULANG.map((b) => baris(NAMA_BAGIAN[b], `${jumlahBaris(data, b)} baris`))}
        {baris("Kontrak awal (wajib)", ada("kontrak") ? "Terisi" : "Belum diisi")}
        {baris("Penempatan", ada("penempatan") ? "Terisi" : "Belum diisi")}
      </div>

      {hasil?.jenis === "lolos" && (
        <div className="rounded-2xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
          <div className="flex items-center gap-2 font-medium">
            <CheckCircle2 size={18} />
            <span>Data lolos pemeriksaan dan siap disimpan.</span>
          </div>
          {hasil.peringatan.length > 0 && (
            <ul className="mt-2 list-disc space-y-1 pl-6 text-amber-800">
              {hasil.peringatan.map((p) => (
                <li key={p}>{p}</li>
              ))}
            </ul>
          )}
        </div>
      )}

      {hasil?.jenis === "gagal" && (
        <div className="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
          <div className="flex items-start gap-2">
            <AlertCircle size={18} className="mt-0.5 shrink-0" />
            <span>{hasil.pesan}</span>
          </div>
          {hasil.lokasi && (
            <button
              type="button"
              onClick={() => keLangkah(langkahUntuk(hasil.lokasi!.langkah))}
              className="mt-3 rounded-xl border border-red-300 bg-white px-3 py-1.5 text-sm
                font-medium text-red-700 transition hover:bg-red-100"
            >
              Buka langkah {langkahUntuk(hasil.lokasi.langkah)}
            </button>
          )}
        </div>
      )}

      <div className="flex flex-wrap gap-3">
        <button
          type="button"
          onClick={periksa}
          disabled={bekerja !== null}
          className="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2
            text-sm font-medium text-gray-700 transition hover:bg-gray-100
            disabled:cursor-not-allowed disabled:opacity-50"
        >
          {bekerja === "periksa" ? (
            <LoaderCircle size={16} className="animate-spin" />
          ) : (
            <ShieldCheck size={16} />
          )}
          <span>Periksa</span>
        </button>

        <button
          type="button"
          onClick={simpan}
          disabled={bekerja !== null}
          className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
            font-medium text-white transition hover:bg-blue-600 disabled:cursor-not-allowed
            disabled:opacity-50"
        >
          {bekerja === "simpan" && <LoaderCircle size={16} className="animate-spin" />}
          <span>Simpan karyawan</span>
        </button>
      </div>
    </div>
  );
}
