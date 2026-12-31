"use client";

import { urlHalaman } from "@/src/lib/rute";
import { useRef, useState } from "react";
import Link from "next/link";
import { useParams, useSearchParams } from "next/navigation";
import { toast } from "sonner";
import { ArrowLeft, Camera, LoaderCircle, LogOut, UserCog } from "lucide-react";
import { getDetailKaryawan } from "@/service/hrd/karyawanDetailService";
import { getFotoKaryawan, periksaFileFoto } from "@/service/hrd/karyawanBerkasService";
import { unggahFotoKaryawan } from "@/service/hrd/karyawanDokumenService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import AvatarKaryawan from "../AvatarKaryawan";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";
import { useMuat } from "./useMuat";
import { BadgeKecil, PanelGalat, PanelMemuat, STATUS_KERJA } from "./komponenDetail";
import TabRingkasan from "./TabRingkasan";
import TabProfil from "./TabProfil";
import TabKontrak from "./TabKontrak";
import TabPenempatan from "./TabPenempatan";
import TabBerkas from "./TabBerkas";
import TabRiwayat from "./TabRiwayat";
import DialogKaryawanKeluar from "./DialogKaryawanKeluar";
import DialogUbahStatusKerja from "./DialogUbahStatusKerja";

const TAB = [
  { id: "ringkasan", label: "Ringkasan" },
  { id: "profil", label: "Profil" },
  { id: "kontrak", label: "Kontrak" },
  { id: "penempatan", label: "Penempatan" },
  { id: "berkas", label: "Berkas" },
  { id: "riwayat", label: "Riwayat perubahan" },
] as const;

type IdTab = (typeof TAB)[number]["id"];

export default function KaryawanDetailPage() {
  const { module, kd } = useParams<{ module: string; kd: string }>();
  const tabAwal = useSearchParams().get("tab");
  const [tab, setTab] = useState<IdTab>(TAB.find((t) => t.id === tabAwal)?.id ?? "ringkasan");
  const inputFoto = useRef<HTMLInputElement>(null);
  const [mengunggahFoto, setMengunggahFoto] = useState(false);
  const [dialog, setDialog] = useState<"keluar" | "status" | null>(null);
  const izin = useIzinHalaman();

  const detail = useMuat(() => getDetailKaryawan(kd), kd, "Data karyawan gagal dimuat");
  const foto = useMuat(() => getFotoKaryawan(kd), kd, "Foto gagal dimuat");

  const gantiFoto = async (file: File | undefined) => {
    if (!file || mengunggahFoto) return;

    const salah = periksaFileFoto(file);

    if (salah) {
      toast.error(salah);
      return;
    }

    setMengunggahFoto(true);

    try {
      await unggahFotoKaryawan(kd, file);
      toast.success("Foto diperbarui");
      foto.muatUlang();
    } catch (error) {
      toast.error(getErrorMessage(error, "Foto gagal diunggah"));
    } finally {
      setMengunggahFoto(false);

      if (inputFoto.current) inputFoto.current.value = "";
    }
  };

  const kembali = (
    <Link
      href={urlHalaman(module, "karyawan")}
      className="inline-flex w-fit items-center gap-2 rounded-xl border border-blue-500 bg-blue-500
        px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600"
    >
      <ArrowLeft size={16} /> Kembali ke Master Karyawan
    </Link>
  );

  if (detail.memuat) {
    return (
      <div className="space-y-4">
        {kembali}
        <PanelMemuat />
      </div>
    );
  }

  if (detail.galat || !detail.data) {
    return (
      <div className="space-y-4">
        {kembali}
        <PanelGalat pesan={detail.galat ?? "Karyawan tidak ditemukan"} onUlang={detail.muatUlang} />
      </div>
    );
  }

  const d = detail.data.data;
  const u = d.umum;
  const status = u.status_kerja ? STATUS_KERJA[u.status_kerja] : null;
  const nama = [u.gelar_depan, u.nama_lengkap, u.gelar_belakang].filter(Boolean).join(" ");
  const sudahKeluar = u.status_kerja === "KELUAR";

  // Seluruh halaman dimuat ulang: tab, ringkasan, dan lencana status ikut diperbarui
  const selesaiDialog = () => {
    setDialog(null);
    detail.muatUlang();
  };

  return (
    <div className="space-y-6">
      {kembali}

      <div
        className="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm
          sm:flex-row sm:items-center"
      >
        <div className="relative shrink-0 self-start sm:self-auto">
          <AvatarKaryawan url={foto.data?.data?.url_kecil} nama={u.nama_lengkap} ukuran={96} />

          {izin.edit && (
<button
            type="button"
            title="Ganti foto"
            aria-label="Ganti foto"
            disabled={mengunggahFoto}
            onClick={() => inputFoto.current?.click()}
            className="absolute right-0 bottom-0 inline-flex h-8 w-8 items-center justify-center
              rounded-full border border-gray-200 bg-white text-gray-600 shadow transition
              hover:bg-gray-50 disabled:opacity-60"
          >
            {mengunggahFoto ? (
              <LoaderCircle size={15} className="animate-spin" />
            ) : (
              <Camera size={15} />
            )}
          </button>
)}

          <input
            ref={inputFoto}
            type="file"
            accept="image/jpeg,image/png"
            className="hidden"
            onChange={(e) => void gantiFoto(e.target.files?.[0])}
          />
        </div>

        <div className="min-w-0 flex-1">
          <h1 className="text-2xl font-bold break-words text-gray-800">{nama}</h1>
          <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm text-gray-500">
            <span className="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-600">
              {u.nomor_induk}
            </span>
            {status && <BadgeKecil cls={status.cls}>{status.label}</BadgeKecil>}
            {u.jabatan && <span>{u.jabatan}</span>}
            {u.perusahaan && <span>· {u.perusahaan}</span>}
            {u.tgl_masuk_pertama && <span>· Masuk {formatTanggal(u.tgl_masuk_pertama)}</span>}
          </div>
        </div>

        <div className="flex shrink-0 flex-wrap gap-2 self-start sm:self-center">
          {izin.edit && (
<button
            type="button"
            onClick={() => setDialog("status")}
            className="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 px-3 py-2
              text-sm font-medium text-gray-700 transition hover:bg-gray-100"
          >
            <UserCog size={15} /> {sudahKeluar ? "Aktifkan kembali" : "Ubah status kerja"}
          </button>
)}

          {izin.hapus && !sudahKeluar && (
            <button
              type="button"
              onClick={() => setDialog("keluar")}
              className="inline-flex items-center gap-1.5 rounded-xl border border-red-300 px-3 py-2
                text-sm font-medium text-red-600 transition hover:bg-red-50"
            >
              <LogOut size={15} /> Karyawan keluar
            </button>
          )}
        </div>
      </div>

      <div role="tablist" className="flex gap-1 overflow-x-auto border-b border-gray-200 pb-px">
        {TAB.map((t) => (
          <button
            key={t.id}
            type="button"
            role="tab"
            aria-selected={tab === t.id}
            onClick={() => setTab(t.id)}
            className={`-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition ${
              tab === t.id
                ? "border-blue-500 text-blue-600"
                : "border-transparent text-gray-500 hover:text-gray-800"
            }`}
          >
            {t.label}
          </button>
        ))}
      </div>

      {tab === "ringkasan" && <TabRingkasan detail={d} />}
      {tab === "profil" && <TabProfil detail={d} onUbah={detail.muatUlang} />}
      {tab === "kontrak" && <TabKontrak kd={kd} onUbah={detail.muatUlang} />}
      {tab === "penempatan" && <TabPenempatan kd={kd} onUbah={detail.muatUlang} />}
      {tab === "berkas" && <TabBerkas kd={kd} />}
      {tab === "riwayat" && <TabRiwayat kd={kd} />}

      {dialog === "keluar" && (
        <DialogKaryawanKeluar
          kd={kd}
          nama={nama}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiDialog}
        />
      )}

      {dialog === "status" && (
        <DialogUbahStatusKerja
          kd={kd}
          nama={nama}
          statusSekarang={u.status_kerja}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiDialog}
        />
      )}
    </div>
  );
}
