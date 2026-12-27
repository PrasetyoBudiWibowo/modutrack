"use client";

import { useState } from "react";
import Swal from "sweetalert2";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { getOpsiKaryawan } from "@/service/hrd/karyawanService";
import { getRiwayatKontrak } from "@/service/hrd/karyawanDetailService";
import { karyawanKeluar } from "@/service/hrd/karyawanStatusKerjaService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { useMuat } from "./useMuat";
import {
  Modal,
  geserHari,
  inputCls,
  kapitalkan,
  labelCls,
  tombolBatal,
  tombolUtama,
} from "./komponenKontrak";

// Alasan yang pada umumnya tidak menimbulkan ganti rugi atas sisa kontrak
const TANPA_GANTI_RUGI = ["HABIS_KONTRAK", "PENSIUN", "MENINGGAL"];

type Props = {
  kd: string;
  nama: string;
  onTutup: () => void;
  onSelesai: () => void;
};

export default function DialogKaryawanKeluar({ kd, nama, onTutup, onSelesai }: Props) {
  const opsi = useMuat(() => getOpsiKaryawan(), "opsi-alasan-keluar", "Alasan keluar gagal dimuat");
  const kontrak = useMuat(() => getRiwayatKontrak(kd), kd, "Kontrak gagal dimuat");

  const hariIni = todayLocal();

  const [terakhir, setTerakhir] = useState(hariIni);
  const [kdAlasan, setKdAlasan] = useState("");
  const [nomorSurat, setNomorSurat] = useState("");
  const [catatan, setCatatan] = useState("");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const daftarAlasan = opsi.data?.data.alasan_keluar ?? [];
  const alasan = daftarAlasan.find((a) => a.kd_alasan_keluar === kdAlasan);
  const mulaiKeluar = terakhir ? geserHari(terakhir, 1) : null;

  // Kontrak berjangka yang masih terbuka dan baru berakhir sesudah hari terakhir bekerja
  const kontrakSisa = terakhir
    ? (kontrak.data?.data ?? []).find(
        (k) =>
          k.dibatalkan === "TIDAK" &&
          k.sebab_berakhir === null &&
          k.tgl_selesai !== null &&
          k.tgl_selesai > terakhir,
      )
    : undefined;

  const perluCatatanHukum = !!kontrakSisa && !!alasan && !TANPA_GANTI_RUGI.includes(alasan.kode);

  const kirim = async () => {
    if (!terakhir) return setPesan("Hari terakhir bekerja wajib diisi");
    if (!kdAlasan) return setPesan("Pilih alasan keluar dulu");

    setPesan(null);

    const yakin = await Swal.fire({
      icon: "warning",
      title: "Catat karyawan keluar?",
      text:
        `${nama} dicatat keluar. Hari terakhir bekerja ${formatTanggal(terakhir)}, status Keluar ` +
        `mulai ${formatTanggal(mulaiKeluar)}. Kontrak, penempatan, dan atasan yang masih terbuka ` +
        "ditutup, dan akun login dinonaktifkan. Menutup kontrak dan penempatan tidak otomatis " +
        "dibuka kembali bila pencatatan ini dibatalkan.",
      showCancelButton: true,
      confirmButtonText: "Ya, catat keluar",
      cancelButtonText: "Kembali",
      confirmButtonColor: "#dc2626",
    });

    if (!yakin.isConfirmed) return;

    setMengirim(true);

    try {
      const r = await karyawanKeluar(kd, {
        tgl_hari_terakhir: terakhir,
        kd_alasan_keluar: kdAlasan,
        nomor_surat: nomorSurat.trim(),
        catatan: catatan.trim(),
      });

      toast.success("Karyawan dicatat keluar");
      r.data.peringatan.forEach((p) => toast.warning(p, { duration: 12000 }));
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Karyawan gagal dicatat keluar"));
      setMengirim(false);
    }
  };

  return (
    <Modal
      judul="Karyawan keluar"
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button
            type="button"
            onClick={kirim}
            disabled={mengirim || opsi.memuat}
            className="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm
              font-medium text-white transition hover:bg-red-700 disabled:opacity-60"
          >
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Catat keluar
          </button>
        </>
      }
    >
      <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm font-medium text-gray-700">
        {nama}
      </div>

      {opsi.galat && (
        <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{opsi.galat}</p>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Hari terakhir bekerja</label>
          <InputTanggal value={terakhir} onChange={setTerakhir} max={hariIni} disabled={mengirim} />
          {mulaiKeluar && (
            <p className="mt-1 text-xs text-gray-500">
              Status Keluar mulai {formatTanggal(mulaiKeluar)}
            </p>
          )}
        </div>

        <div>
          <label className={labelCls}>Alasan keluar</label>
          <select
            value={kdAlasan}
            onChange={(e) => setKdAlasan(e.target.value)}
            disabled={mengirim || opsi.memuat}
            className={inputCls}
          >
            <option value="">{opsi.memuat ? "Memuat..." : "Pilih alasan"}</option>
            {daftarAlasan.map((a) => (
              <option key={a.kd_alasan_keluar} value={a.kd_alasan_keluar}>
                {a.nama}
              </option>
            ))}
          </select>
          {alasan?.bisa_dipekerjakan_lagi === "TIDAK" && (
            <p className="mt-1 text-xs text-red-600">
              Dengan alasan ini karyawan tidak dapat dipekerjakan kembali.
            </p>
          )}
        </div>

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

      {perluCatatanHukum && kontrakSisa && (
        <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
          Kontrak berjangka ini baru berakhir {formatTanggal(kontrakSisa.tgl_selesai)}. Pemutusan
          sebelum masa kontrak habis dapat menimbulkan kewajiban ganti rugi atau uang kompensasi
          (Pasal 62 UU Ketenagakerjaan dan PP 35/2021). Pastikan dasar dan nomor suratnya jelas, dan
          konsultasikan ke bagian hukum bila perlu.
        </p>
      )}

      <ul className="list-disc space-y-1 rounded-xl bg-blue-50 py-2 pr-3 pl-7 text-xs text-blue-800">
        <li>
          Kontrak, penempatan, dan atasan yang masih terbuka ditutup pada hari terakhir bekerja.
        </li>
        <li>
          Akun login dinonaktifkan mulai tanggal keluar. Bila hari terakhir adalah hari ini, akun
          masih aktif sampai besok.
        </li>
        <li>Bila karyawan ini atasan orang lain, atasan penggantinya perlu ditetapkan.</li>
      </ul>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
