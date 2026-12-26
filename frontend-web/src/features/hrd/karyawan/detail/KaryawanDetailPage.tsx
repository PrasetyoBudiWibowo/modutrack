"use client";

import { useState } from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { ArrowLeft } from "lucide-react";
import { getDetailKaryawan } from "@/service/hrd/karyawanDetailService";
import { getFotoKaryawan } from "@/service/hrd/karyawanBerkasService";
import { formatTanggal } from "@/src/lib/format";
import AvatarKaryawan from "../AvatarKaryawan";
import { useMuat } from "./useMuat";
import { BadgeKecil, PanelGalat, PanelMemuat, STATUS_KERJA } from "./komponenDetail";
import TabRingkasan from "./TabRingkasan";
import TabProfil from "./TabProfil";
import TabKontrak from "./TabKontrak";
import TabPenempatan from "./TabPenempatan";
import TabRiwayat from "./TabRiwayat";

const TAB = [
  { id: "ringkasan", label: "Ringkasan" },
  { id: "profil", label: "Profil" },
  { id: "kontrak", label: "Kontrak" },
  { id: "penempatan", label: "Penempatan" },
  { id: "riwayat", label: "Riwayat perubahan" },
] as const;

type IdTab = (typeof TAB)[number]["id"];

export default function KaryawanDetailPage() {
  const { module, kd } = useParams<{ module: string; kd: string }>();
  const [tab, setTab] = useState<IdTab>("ringkasan");

  const detail = useMuat(() => getDetailKaryawan(kd), kd, "Data karyawan gagal dimuat");
  const foto = useMuat(() => getFotoKaryawan(kd), kd, "Foto gagal dimuat");

  const kembali = (
    <Link
      href={`/dashboard/${module}/karyawan`}
      className="inline-flex items-center gap-1.5 text-sm text-gray-500 transition
        hover:text-gray-800"
    >
      <ArrowLeft size={16} /> Kembali ke daftar karyawan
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

  return (
    <div className="space-y-6">
      {kembali}

      <div
        className="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm
          sm:flex-row sm:items-center"
      >
        <AvatarKaryawan url={foto.data?.data?.url_kecil} nama={u.nama_lengkap} ukuran={96} />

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
      </div>

      <div role="tablist" className="flex gap-1 overflow-x-auto border-b border-gray-200">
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
      {tab === "profil" && <TabProfil detail={d} />}
      {tab === "kontrak" && <TabKontrak kd={kd} />}
      {tab === "penempatan" && <TabPenempatan kd={kd} />}
      {tab === "riwayat" && <TabRiwayat kd={kd} />}
    </div>
  );
}
