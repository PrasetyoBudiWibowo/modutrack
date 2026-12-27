"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import type { StatusKerja } from "@/service/hrd/karyawanService";
import { ubahStatusKerja, type StatusBisaDiubah } from "@/service/hrd/karyawanStatusKerjaService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";
import { STATUS_KERJA } from "./komponenDetail";
import { Modal, inputCls, kapitalkan, labelCls, tombolBatal, tombolUtama } from "./komponenKontrak";

const PILIHAN: StatusBisaDiubah[] = ["AKTIF", "CUTI_PANJANG", "SKORSING"];

const KETERANGAN: Record<StatusBisaDiubah, string> = {
  AKTIF: "Karyawan bekerja kembali seperti biasa.",
  CUTI_PANJANG:
    "Karyawan tidak bekerja untuk sementara (cuti panjang). Kontrak dan penempatan tidak berubah.",
  SKORSING: "Karyawan dibebastugaskan sementara. Kontrak dan penempatan tidak berubah.",
};

type Props = {
  kd: string;
  nama: string;
  statusSekarang: StatusKerja | null;
  onTutup: () => void;
  onSelesai: () => void;
};

export default function DialogUbahStatusKerja({
  kd,
  nama,
  statusSekarang,
  onTutup,
  onSelesai,
}: Props) {
  const dariKeluar = statusSekarang === "KELUAR";

  // Karyawan yang keluar hanya bisa diaktifkan kembali
  const pilihan = dariKeluar
    ? (["AKTIF"] as StatusBisaDiubah[])
    : PILIHAN.filter((s) => s !== statusSekarang);

  const [status, setStatus] = useState<StatusBisaDiubah | "">(dariKeluar ? "AKTIF" : "");
  const [mulai, setMulai] = useState(todayLocal());
  const [selesai, setSelesai] = useState("");
  const [nomorSurat, setNomorSurat] = useState("");
  const [catatan, setCatatan] = useState("");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const kirim = async () => {
    if (!status) return setPesan("Pilih status kerja dulu");
    if (!mulai) return setPesan("Tanggal mulai wajib diisi");
    if (status !== "AKTIF" && selesai && selesai < mulai) {
      return setPesan("Tanggal selesai tidak boleh sebelum tanggal mulai");
    }

    setPesan(null);
    setMengirim(true);

    try {
      const r = await ubahStatusKerja(kd, {
        status_kerja: status,
        tgl_mulai: mulai,
        tgl_selesai: status === "AKTIF" ? "" : selesai,
        nomor_surat: nomorSurat.trim(),
        catatan: catatan.trim(),
      });

      toast.success(dariKeluar ? "Karyawan diaktifkan kembali" : "Status kerja diubah");
      r.data.peringatan.forEach((p) => toast.warning(p, { duration: 12000 }));
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Status kerja gagal diubah"));
      setMengirim(false);
    }
  };

  return (
    <Modal
      judul={dariKeluar ? "Aktifkan kembali karyawan" : "Ubah status kerja"}
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Simpan
          </button>
        </>
      }
    >
      <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
        <div className="font-medium">{nama}</div>
        {statusSekarang && (
          <div className="text-xs text-gray-500">
            Status sekarang: {STATUS_KERJA[statusSekarang].label}
          </div>
        )}
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Status baru</label>
          <select
            value={status}
            onChange={(e) => setStatus(e.target.value as StatusBisaDiubah | "")}
            disabled={mengirim}
            className={inputCls}
          >
            <option value="">Pilih status</option>
            {pilihan.map((s) => (
              <option key={s} value={s}>
                {STATUS_KERJA[s].label}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className={labelCls}>Berlaku mulai</label>
          <InputTanggal value={mulai} onChange={setMulai} disabled={mengirim} />
        </div>

        {(status === "CUTI_PANJANG" || status === "SKORSING") && (
          <div className="sm:col-span-2">
            <label className={labelCls}>Sampai tanggal (opsional)</label>
            <div className="sm:w-1/2">
              <InputTanggal value={selesai} onChange={setSelesai} min={mulai} disabled={mengirim} />
            </div>
            <p className="mt-1 text-xs text-gray-500">
              Hari terakhir {status === "CUTI_PANJANG" ? "cuti" : "skorsing"}. Sehari sesudahnya
              status kembali Aktif otomatis. Kosongkan bila belum diketahui; status tetap berjalan
              sampai Anda mengubahnya lagi.
            </p>
          </div>
        )}

        <div>
          <label className={labelCls}>Nomor surat (opsional)</label>
          <input
            value={nomorSurat}
            onChange={kapitalkan(setNomorSurat)}
            maxLength={100}
            disabled={mengirim}
            className={`${inputCls} uppercase`}
          />
        </div>

        <div className="sm:col-span-2">
          <label className={labelCls}>Catatan (opsional)</label>
          <textarea
            value={catatan}
            onChange={kapitalkan(setCatatan)}
            maxLength={500}
            rows={2}
            disabled={mengirim}
            className={`${inputCls} uppercase`}
          />
        </div>
      </div>

      {status && !dariKeluar && (
        <p className="rounded-xl bg-blue-50 px-3 py-2 text-xs text-blue-800">
          {KETERANGAN[status]}
        </p>
      )}

      {dariKeluar && (
        <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
          Setelah diaktifkan kembali, buat kontrak dan penempatan baru. Akun login tidak aktif
          otomatis; super user perlu mengaktifkannya kembali. Karyawan dengan alasan keluar tertentu
          (misalnya diberhentikan) tidak dapat diaktifkan kembali.
        </p>
      )}

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
