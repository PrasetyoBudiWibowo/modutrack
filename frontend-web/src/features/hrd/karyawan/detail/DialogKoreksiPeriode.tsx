"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import {
  koreksiPeriode,
  type HasilKoreksi,
  type JenisKoreksi,
} from "@/service/hrd/karyawanKoreksiService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import { Modal, inputCls, kapitalkan, labelCls, tombolBatal, tombolUtama } from "./komponenKontrak";

type Props = {
  jenis: JenisKoreksi;
  /** Kode baris yang dikoreksi (kd_kontrak, kd_penempatan, kd_karyawan_atasan, atau kd_status_kerja). */
  kd: string;
  judul: string;
  ringkasan: string;
  rincian: string;
  mulai: string;
  selesai: string | null;
  /** Periode wajib punya tanggal selesai (kontrak berjangka). */
  selesaiWajib?: boolean;
  /** Tanggal selesai tidak dapat diubah di sini (kontrak karyawan tetap). */
  selesaiTerkunci?: boolean;
  catatan?: string;
  onTutup: () => void;
  onSelesai: (hasil: HasilKoreksi) => void;
};

export default function DialogKoreksiPeriode({
  jenis,
  kd,
  judul,
  ringkasan,
  rincian,
  mulai: mulaiSemula,
  selesai: selesaiSemula,
  selesaiWajib = false,
  selesaiTerkunci = false,
  catatan,
  onTutup,
  onSelesai,
}: Props) {
  const [mulai, setMulai] = useState(mulaiSemula);
  const [selesai, setSelesai] = useState(selesaiSemula ?? "");
  const [tanpaAkhir, setTanpaAkhir] = useState(selesaiSemula === null);
  const [alasan, setAlasan] = useState("");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const kirim = async () => {
    const selesaiBaru = tanpaAkhir ? null : selesai;

    if (!mulai) return setPesan("Tanggal mulai wajib diisi");
    if (!tanpaAkhir && !selesai)
      return setPesan("Tanggal selesai wajib diisi, atau pilih Tanpa batas akhir");
    if (selesaiBaru && selesaiBaru < mulai)
      return setPesan("Tanggal selesai tidak boleh sebelum tanggal mulai");
    if (mulai === mulaiSemula && selesaiBaru === selesaiSemula)
      return setPesan("Belum ada tanggal yang diubah");
    if (alasan.trim().length < 5)
      return setPesan("Alasan koreksi wajib diisi (minimal 5 karakter)");

    setPesan(null);
    setMengirim(true);

    try {
      const r = await koreksiPeriode(jenis, kd, {
        tgl_mulai: mulai,
        tgl_selesai: selesaiBaru,
        alasan: alasan.trim(),
      });

      toast.success(r.message || "Koreksi tersimpan");
      r.data.peringatan?.forEach((p) => toast.warning(p, { duration: 12000 }));
      onSelesai(r.data);
    } catch (error) {
      setPesan(getErrorMessage(error, "Koreksi gagal disimpan"));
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
            Simpan koreksi
          </button>
        </>
      }
    >
      <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
        <div className="font-medium">{ringkasan}</div>
        <div className="text-xs text-gray-500">
          {rincian} · Sekarang: {formatTanggal(mulaiSemula)} -{" "}
          {selesaiSemula ? formatTanggal(selesaiSemula) : "tanpa batas akhir"}
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Tanggal mulai</label>
          <InputTanggal value={mulai} onChange={setMulai} disabled={mengirim} />
        </div>

        <div>
          <label className={labelCls}>Tanggal selesai</label>
          <InputTanggal
            value={tanpaAkhir ? "" : selesai}
            onChange={setSelesai}
            disabled={mengirim || tanpaAkhir || selesaiTerkunci}
            bukaDi={mulai || undefined}
          />
          {!selesaiWajib && !selesaiTerkunci && (
            <label className="mt-2 flex items-center gap-2 text-xs text-gray-600">
              <input
                type="checkbox"
                checked={tanpaAkhir}
                disabled={mengirim}
                onChange={(e) => setTanpaAkhir(e.target.checked)}
              />
              Tanpa batas akhir
            </label>
          )}
        </div>

        <div className="sm:col-span-2">
          <label className={labelCls}>Alasan koreksi (wajib)</label>
          <textarea
            value={alasan}
            onChange={kapitalkan(setAlasan)}
            maxLength={500}
            rows={2}
            disabled={mengirim}
            placeholder="CONTOH: SALAH KETIK TANGGAL MULAI"
            className={`${inputCls} uppercase`}
          />
        </div>
      </div>

      <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700">
        {catatan ??
          "Koreksi hanya untuk memperbaiki tanggal yang salah input. Periode tidak boleh bertabrakan dengan periode lain. Bila tanggal yang berbatasan dengan periode sebelum atau sesudahnya ikut berubah, gunakan Batalkan lalu buat ulang."}
      </p>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
