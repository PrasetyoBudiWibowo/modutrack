"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { akhiriKontrak, type SebabAkhir } from "@/service/hrd/karyawanKontrakService";
import type { KontrakBaris } from "@/service/hrd/karyawanDetailService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { Modal, inputCls, kapitalkan, labelCls, tombolBatal, tombolUtama } from "./komponenKontrak";

const SEBAB: { nilai: SebabAkhir; label: string }[] = [
  { nilai: "HABIS_MASA", label: "Habis masa kontrak" },
  { nilai: "DIPUTUS", label: "Diputus sebelum waktunya" },
  { nilai: "MUTASI", label: "Mutasi (pindah perusahaan)" },
];

type Props = { kontrak: KontrakBaris; onTutup: () => void; onSelesai: () => void };

export default function DialogAkhiriKontrak({ kontrak, onTutup, onSelesai }: Props) {
  const awal = kontrak.tgl_mulai ?? kontrak.tgl_efektif;
  const akhir = kontrak.tgl_selesai;

  // Tanggal usulan: hari ini, dijepit ke dalam masa kontrak
  const usulan = (() => {
    const hariIni = todayLocal();

    if (hariIni < awal) return awal;
    if (akhir && hariIni > akhir) return akhir;

    return hariIni;
  })();

  const [selesai, setSelesai] = useState(usulan);
  const [sebab, setSebab] = useState<SebabAkhir | "">(
    akhir && usulan === akhir ? "HABIS_MASA" : "",
  );
  const [alasan, setAlasan] = useState("");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const kirim = async () => {
    if (!selesai) return setPesan("Tanggal selesai wajib diisi");
    if (!sebab) return setPesan("Pilih sebab berakhir dulu");

    setPesan(null);
    setMengirim(true);

    try {
      await akhiriKontrak(kontrak.kd_kontrak, {
        tgl_selesai: selesai,
        sebab_berakhir: sebab,
        alasan_berakhir: alasan.trim(),
      });
      toast.success("Kontrak diakhiri");
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Kontrak gagal diakhiri"));
      setMengirim(false);
    }
  };

  return (
    <Modal
      judul="Akhiri kontrak"
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Akhiri kontrak
          </button>
        </>
      }
    >
      <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
        <div className="font-medium">
          {kontrak.jenis?.nama ?? "-"}
          {kontrak.nomor_kontrak ? ` · ${kontrak.nomor_kontrak}` : ""}
        </div>
        <div className="text-xs text-gray-500">
          {kontrak.perusahaan?.nama ?? "-"} · {formatTanggal(awal)} -{" "}
          {akhir ? formatTanggal(akhir) : "tanpa batas akhir"}
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Tanggal selesai</label>
          <InputTanggal
            value={selesai}
            onChange={setSelesai}
            min={awal}
            max={akhir ?? undefined}
            disabled={mengirim}
          />
        </div>
        <div>
          <label className={labelCls}>Sebab berakhir</label>
          <select
            value={sebab}
            onChange={(e) => setSebab(e.target.value as SebabAkhir | "")}
            disabled={mengirim}
            className={inputCls}
          >
            <option value="">Pilih sebab</option>
            {SEBAB.map((s) => (
              <option key={s.nilai} value={s.nilai}>
                {s.label}
              </option>
            ))}
          </select>
        </div>
        <div className="sm:col-span-2">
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

      <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700">
        Mengakhiri kontrak tidak membuat kontrak baru dan tidak mengubah status kerja karyawan.
        Untuk melanjutkan kerja, gunakan Perpanjang. Untuk memberhentikan karyawan, gunakan tombol
        Karyawan keluar di kepala halaman.
      </p>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
