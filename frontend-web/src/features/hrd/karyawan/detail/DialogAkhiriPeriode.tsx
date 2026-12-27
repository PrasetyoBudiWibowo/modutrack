"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { Modal, inputCls, kapitalkan, labelCls, tombolBatal, tombolUtama } from "./komponenKontrak";

type Props = {
  judul: string;
  ringkasan: string;
  rincian: string;
  mulai: string;
  selesaiSemula: string | null;
  catatan?: string;
  onKirim: (tglSelesai: string, alasan: string) => Promise<unknown>;
  onTutup: () => void;
  onSelesai: () => void;
};

export default function DialogAkhiriPeriode({
  judul,
  ringkasan,
  rincian,
  mulai,
  selesaiSemula,
  catatan,
  onKirim,
  onTutup,
  onSelesai,
}: Props) {
  const usulan = (() => {
    const hariIni = todayLocal();

    if (hariIni < mulai) return mulai;
    if (selesaiSemula && hariIni > selesaiSemula) return selesaiSemula;

    return hariIni;
  })();

  const [selesai, setSelesai] = useState(usulan);
  const [alasan, setAlasan] = useState("");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const kirim = async () => {
    if (!selesai) return setPesan("Tanggal selesai wajib diisi");

    setPesan(null);
    setMengirim(true);

    try {
      await onKirim(selesai, alasan.trim());
      toast.success("Periode diakhiri");
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Periode gagal diakhiri"));
      setMengirim(false);
    }
  };

  return (
    <Modal
      judul={judul}
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Akhiri
          </button>
        </>
      }
    >
      <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
        <div className="font-medium">{ringkasan}</div>
        <div className="text-xs text-gray-500">
          {rincian} · {formatTanggal(mulai)} -{" "}
          {selesaiSemula ? formatTanggal(selesaiSemula) : "sekarang"}
        </div>
      </div>

      <div className="grid gap-4">
        <div>
          <label className={labelCls}>Tanggal selesai</label>
          <InputTanggal
            value={selesai}
            onChange={setSelesai}
            min={mulai}
            max={selesaiSemula ?? undefined}
            disabled={mengirim}
          />
        </div>
        <div>
          <label className={labelCls}>Alasan (opsional)</label>
          <textarea
            value={alasan}
            onChange={kapitalkan(setAlasan)}
            maxLength={500}
            rows={2}
            disabled={mengirim}
            className={`${inputCls} uppercase`}
          />
        </div>
      </div>

      {catatan && (
        <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700">{catatan}</p>
      )}

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
