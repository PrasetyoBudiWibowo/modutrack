"use client";

import { urlHalaman } from "@/src/lib/rute";
import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import Swal from "sweetalert2";
import { toast } from "sonner";
import { ArrowLeft, FilePen, LoaderCircle, Plus, Trash2 } from "lucide-react";
import {
  buangDraftKaryawan,
  buatDraftKaryawan,
  getDraftKaryawan,
  type DraftRingkas,
} from "@/service/hrd/karyawanDraftService";
import { formatTanggal } from "@/src/lib/format";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { LANGKAH_TERAKHIR } from "./langkahDraft";

export default function KaryawanDraftPage() {
  const { module } = useParams<{ module: string }>();
  const router = useRouter();

  const [daftar, setDaftar] = useState<DraftRingkas[] | null>(null);
  const [galat, setGalat] = useState<string | null>(null);
  const [membuat, setMembuat] = useState(false);
  const [membuang, setMembuang] = useState<string | null>(null);

  const muat = useCallback(async () => {
    try {
      const r = await getDraftKaryawan();
      setDaftar(r.data);
      setGalat(null);
    } catch (error) {
      setGalat(getErrorMessage(error, "Daftar draft gagal dimuat"));
    }
  }, []);

  useEffect(() => {
    void muat();
  }, [muat]);

  const buka = (kd: string) => router.push(urlHalaman(module, "karyawan", "draft", kd));

  const baru = async () => {
    setMembuat(true);

    try {
      const r = await buatDraftKaryawan();
      buka(r.data.kd_draft);
    } catch (error) {
      toast.error(getErrorMessage(error, "Draft baru gagal dibuat"));
      setMembuat(false);
    }
  };

  const buang = async (d: DraftRingkas) => {
    const konfirmasi = await Swal.fire({
      icon: "warning",
      title: "Buang draft ini?",
      text: `Isian pada "${d.judul || "Draft tanpa nama"}" akan dihapus dan tidak bisa dikembalikan.`,
      showCancelButton: true,
      confirmButtonText: "Buang",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc2626",
    });

    if (!konfirmasi.isConfirmed) return;

    setMembuang(d.kd_draft);

    try {
      await buangDraftKaryawan(d.kd_draft);
      toast.success("Draft dibuang");
      await muat();
    } catch (error) {
      toast.error(getErrorMessage(error, "Draft gagal dibuang"));
    } finally {
      setMembuang(null);
    }
  };

  if (!daftar && !galat) {
    return (
      <div className="flex items-center justify-center gap-2 py-24 text-gray-500">
        <LoaderCircle size={20} className="animate-spin" />
        <span>Memuat data...</span>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <Link
            href={urlHalaman(module, "karyawan")}
            className="mb-2 inline-flex items-center gap-1 text-sm text-gray-500 transition
              hover:text-gray-700"
          >
            <ArrowLeft size={14} />
            <span>Daftar karyawan</span>
          </Link>
          <h1 className="text-2xl font-bold text-gray-800">Draft saya</h1>
          <p className="mt-1 text-sm text-gray-500">
            Isian tersimpan otomatis dan hanya bisa dilihat olehmu. Draft yang lama tidak disentuh
            akan dihapus sendiri.
          </p>
        </div>

        <button
          type="button"
          onClick={baru}
          disabled={membuat}
          className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
            font-medium text-white transition hover:bg-blue-600 disabled:cursor-not-allowed
            disabled:opacity-60"
        >
          {membuat ? <LoaderCircle size={16} className="animate-spin" /> : <Plus size={16} />}
          <span>Draft baru</span>
        </button>
      </div>

      {galat && (
        <div className="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
          {galat}
        </div>
      )}

      {daftar && daftar.length === 0 && (
        <div
          className="rounded-2xl border border-dashed border-gray-300 bg-white py-16 text-center
            text-sm text-gray-500"
        >
          Belum ada draft. Klik <strong>Draft baru</strong> untuk mulai menambah karyawan.
        </div>
      )}

      {daftar && daftar.length > 0 && (
        <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
          <ul className="divide-y divide-gray-100">
            {daftar.map((d) => (
              <li
                key={d.kd_draft}
                className="flex flex-col gap-3 p-4 md:flex-row md:items-center md:justify-between"
              >
                <div className="flex items-start gap-3">
                  <div className="rounded-xl bg-blue-50 p-2 text-blue-600">
                    <FilePen size={18} />
                  </div>
                  <div>
                    <div className="font-medium text-gray-800">{d.judul || "Draft tanpa nama"}</div>
                    <div className="mt-0.5 text-xs text-gray-500">
                      Langkah {Math.min(d.langkah_terakhir, LANGKAH_TERAKHIR)} dari{" "}
                      {LANGKAH_TERAKHIR} · diubah {formatTanggal(d.tgl_ubah)}{" "}
                      {d.waktu_ubah.slice(0, 5)}
                      {d.kedaluwarsa_pada && (
                        <> · dihapus otomatis {formatTanggal(d.kedaluwarsa_pada)}</>
                      )}
                    </div>
                  </div>
                </div>

                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={() => buka(d.kd_draft)}
                    className="rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white
                      transition hover:bg-blue-600"
                  >
                    Lanjutkan
                  </button>
                  <button
                    type="button"
                    onClick={() => buang(d)}
                    disabled={membuang === d.kd_draft}
                    title="Buang draft"
                    className="rounded-xl border border-gray-300 p-2 text-gray-600 transition
                      hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
                  >
                    {membuang === d.kd_draft ? (
                      <LoaderCircle size={16} className="animate-spin" />
                    ) : (
                      <Trash2 size={16} />
                    )}
                  </button>
                </div>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
}
