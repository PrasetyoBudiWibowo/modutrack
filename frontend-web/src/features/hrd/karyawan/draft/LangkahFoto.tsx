"use client";

import { useEffect, useRef, useState, type DragEvent } from "react";
import Swal from "sweetalert2";
import { toast } from "sonner";
import { ImagePlus, LoaderCircle, Trash2 } from "lucide-react";
import {
  formatUkuran,
  hapusFotoDraft,
  periksaFileFoto,
  unggahFotoDraft,
} from "@/service/hrd/karyawanBerkasService";
import { berkasDefault } from "@/src/lib/berkasDefault";
import { getErrorMessage } from "@/src/lib/errorMessage";
import type { FotoDraftState } from "./useFotoDraft";

type Props = {
  kd: string;
  fotoDraft: FotoDraftState;
};

export default function LangkahFoto({ kd, fotoDraft }: Props) {
  const { foto, setFoto, memuat, galat, segarkan } = fotoDraft;

  const inputRef = useRef<HTMLInputElement>(null);
  const pratinjauRef = useRef<string | null>(null);

  const [pratinjau, setPratinjau] = useState<string | null>(null);
  const [mengunggah, setMengunggah] = useState(false);
  const [progres, setProgres] = useState(0);
  const [menghapus, setMenghapus] = useState(false);
  const [diseret, setDiseret] = useState(false);
  const [pesan, setPesan] = useState<string | null>(null);

  const [percobaan, setPercobaan] = useState(0);
  const [gambarGagal, setGambarGagal] = useState(false);

  useEffect(
    () => () => {
      if (pratinjauRef.current) URL.revokeObjectURL(pratinjauRef.current);
    },
    [],
  );

  const sibuk = mengunggah || menghapus;

  const lepasPratinjau = () => {
    if (pratinjauRef.current) URL.revokeObjectURL(pratinjauRef.current);

    pratinjauRef.current = null;
    setPratinjau(null);
  };

  const proses = async (file: File | undefined) => {
    if (!file || sibuk) return;

    const salah = periksaFileFoto(file);

    if (salah) {
      setPesan(salah);
      return;
    }

    setPesan(null);
    setProgres(0);
    setMengunggah(true);

    lepasPratinjau();
    pratinjauRef.current = URL.createObjectURL(file);
    setPratinjau(pratinjauRef.current);

    try {
      const r = await unggahFotoDraft(kd, file, setProgres);

      setFoto(r.data);
      setPercobaan(0);
      setGambarGagal(false);
      toast.success("Foto berhasil diunggah");
    } catch (error) {
      setPesan(getErrorMessage(error, "Foto gagal diunggah"));
    } finally {
      lepasPratinjau();
      setMengunggah(false);

      if (inputRef.current) inputRef.current.value = "";
    }
  };

  const hapus = async () => {
    const konfirmasi = await Swal.fire({
      icon: "warning",
      title: "Hapus foto?",
      text: "Foto karyawan ini akan dihapus dari draft.",
      showCancelButton: true,
      confirmButtonText: "Ya, hapus",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc2626",
    });

    if (!konfirmasi.isConfirmed) return;

    setMenghapus(true);
    setPesan(null);

    try {
      await hapusFotoDraft(kd);
      setFoto(null);
      toast.success("Foto dihapus");
    } catch (error) {
      setPesan(getErrorMessage(error, "Foto gagal dihapus"));
    } finally {
      setMenghapus(false);
    }
  };

  const saatSeret = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setDiseret(e.type === "dragover" || e.type === "dragenter");
  };

  const saatLepas = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    setDiseret(false);
    void proses(e.dataTransfer.files?.[0]);
  };

  const saatGambarGagal = () => {
    if (percobaan === 0) {
      setPercobaan(1);
      void segarkan();
      return;
    }

    setGambarGagal(true);
  };

  const sumber = pratinjau ?? (foto && !gambarGagal ? foto.url : berkasDefault("foto"));

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-semibold text-gray-800">Foto karyawan</h2>
        <p className="mt-1 text-sm text-gray-500">
          Boleh dikosongkan dan dilengkapi nanti. Gunakan foto formal dengan wajah terlihat jelas.
        </p>
      </div>

      {memuat ? (
        <div className="flex items-center gap-2 py-10 text-gray-500">
          <LoaderCircle size={18} className="animate-spin" />
          <span>Memuat foto...</span>
        </div>
      ) : (
        <div className="flex flex-col gap-6 sm:flex-row sm:items-start">
          <div
            className="relative w-44 shrink-0 overflow-hidden rounded-2xl border border-gray-200
              bg-gray-100"
          >
            <div className="aspect-[3/4] w-full">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                key={sumber}
                src={sumber}
                alt={foto ? "Foto karyawan" : "Foto belum diunggah"}
                onError={pratinjau || !foto ? undefined : saatGambarGagal}
                className={`h-full w-full object-cover ${mengunggah ? "opacity-60" : ""}`}
              />
            </div>

            {mengunggah && (
              <div
                className="absolute inset-0 flex flex-col items-center justify-center gap-2
                  bg-white/50"
              >
                <LoaderCircle size={22} className="animate-spin text-blue-600" />
                <span className="text-xs font-medium text-gray-700">
                  {progres < 100 ? `${progres}%` : "Memproses..."}
                </span>
              </div>
            )}
          </div>

          <div className="min-w-0 flex-1 space-y-4">
            <div
              onDragEnter={saatSeret}
              onDragOver={saatSeret}
              onDragLeave={saatSeret}
              onDrop={saatLepas}
              className={`rounded-2xl border-2 border-dashed p-6 text-center transition ${
                diseret ? "border-blue-400 bg-blue-50" : "border-gray-300 bg-gray-50"
              }`}
            >
              <ImagePlus size={28} className="mx-auto text-gray-400" />
              <p className="mt-2 text-sm text-gray-600">Seret foto ke sini, atau</p>

              <button
                type="button"
                onClick={() => inputRef.current?.click()}
                disabled={sibuk}
                className="mt-3 inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2
                  text-sm font-medium text-white transition hover:bg-blue-600
                  disabled:cursor-not-allowed disabled:opacity-60"
              >
                {mengunggah && <LoaderCircle size={14} className="animate-spin" />}
                <span>{foto ? "Ganti foto" : "Pilih foto"}</span>
              </button>

              <input
                ref={inputRef}
                type="file"
                accept="image/jpeg,image/png"
                className="hidden"
                onChange={(e) => void proses(e.target.files?.[0])}
              />

              <p className="mt-3 text-xs text-gray-500">
                JPG atau PNG, maksimal 5 MB. Foto diperkecil otomatis dan data lokasi di dalamnya
                dihapus.
              </p>
            </div>

            {mengunggah && (
              <div className="h-1.5 overflow-hidden rounded-full bg-gray-200">
                <div
                  className="h-full rounded-full bg-blue-500 transition-all"
                  style={{ width: `${progres}%` }}
                />
              </div>
            )}

            {(pesan || galat) && (
              <div
                className="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm
                  text-red-700"
              >
                {pesan ?? galat}
              </div>
            )}

            {foto && !mengunggah && (
              <div
                className="flex flex-wrap items-center justify-between gap-3 rounded-xl border
                  border-gray-200 px-4 py-3"
              >
                <div className="min-w-0 text-sm">
                  <div className="truncate font-medium text-gray-800" title={foto.nama_file_asli}>
                    {foto.nama_file_asli}
                  </div>
                  <div className="text-xs text-gray-500">
                    {foto.mime === "image/png" ? "PNG" : "JPG"} · {formatUkuran(foto.ukuran_byte)}
                  </div>
                </div>

                <button
                  type="button"
                  onClick={hapus}
                  disabled={sibuk}
                  className="inline-flex items-center gap-2 rounded-xl border border-red-300 px-3
                    py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50
                    disabled:cursor-not-allowed disabled:opacity-50"
                >
                  {menghapus ? (
                    <LoaderCircle size={14} className="animate-spin" />
                  ) : (
                    <Trash2 size={14} />
                  )}
                  <span>Hapus</span>
                </button>
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
