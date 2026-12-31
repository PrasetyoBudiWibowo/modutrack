"use client";

import { useCallback, useEffect, useMemo, useState } from "react";
import { Plus } from "lucide-react";
import ModalCreateUser from "@/src/components/ui/user/modal/ModalCreateUser";
import HelpPanel from "@/src/components/ui/common/HelpPanel";
import {
  getPermintaan,
  type PermintaanAkun,
  type StatusPermintaan,
} from "@/service/user/userPermintaanService";
import { formatTanggal } from "@/src/lib/userStatus";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";

type Filter = StatusPermintaan | "SEMUA";

const FILTERS: { value: Filter; label: string }[] = [
  { value: "SEMUA", label: "Semua" },
  { value: "MENUNGGU", label: "Menunggu" },
  { value: "DISETUJUI", label: "Disetujui" },
  { value: "DITOLAK", label: "Ditolak" },
];

const BADGE: Record<StatusPermintaan, string> = {
  MENUNGGU: "bg-yellow-100 text-yellow-800",
  DISETUJUI: "bg-green-100 text-green-700",
  DITOLAK: "bg-red-100 text-red-700",
};

const LABEL: Record<StatusPermintaan, string> = {
  MENUNGGU: "Menunggu super admin",
  DISETUJUI: "Disetujui",
  DITOLAK: "Ditolak",
};

export default function AkunPage() {
  const izin = useIzinHalaman();
  const [items, setItems] = useState<PermintaanAkun[]>([]);
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState<Filter>("SEMUA");
  const [buat, setBuat] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await getPermintaan("akun");
      setItems(res.data ?? []);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const refresh = async () => {
    setLoading(true);
    await load();
  };

  const tampil = useMemo(
    () => (filter === "SEMUA" ? items : items.filter((p) => p.status === filter)),
    [items, filter],
  );

  return (
    <div className="space-y-4">
      {buat && <ModalCreateUser basis="akun" onClose={() => setBuat(false)} onSuccess={refresh} />}

      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-xl font-semibold text-gray-800">Akun</h1>
          <p className="text-sm text-gray-500">
            Ajukan akun login baru. Akun yang bukan dari karyawan baru aktif setelah disetujui super
            admin.
          </p>
        </div>

        {izin.insert && (
          <button
            type="button"
            onClick={() => setBuat(true)}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
              font-medium text-white transition hover:bg-blue-600"
          >
            <Plus size={18} />
            <span>Ajukan Akun</span>
          </button>
        )}
      </div>

      <HelpPanel title="Cara mengajukan akun">
        <ol className="list-decimal space-y-1 pl-5">
          <li>
            <b>Ambil dari karyawan:</b> pilih karyawan yang belum punya akun. Akun langsung aktif
            dan berhubungan dengan data karyawan itu.
          </li>
          <li>
            <b>Bukan dari karyawan:</b> isi perusahaan, penanggung jawab, alasan, masa berlaku, dan
            lampirkan berkas PDF. Permintaan menunggu persetujuan super admin.
          </li>
          <li>
            Setelah disetujui, super admin menyerahkan password sementara kepada Anda. Anda tidak
            dapat menyetujui permintaan sendiri.
          </li>
        </ol>
        <p className="text-gray-500">
          Status permintaan yang Anda ajukan dapat dipantau di daftar di bawah.
        </p>
      </HelpPanel>

      <div className="rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
          <div>
            <h2 className="text-base font-semibold text-gray-800">Permintaan yang saya ajukan</h2>
            <p className="text-xs text-gray-500">Akun tanpa karyawan yang Anda ajukan.</p>
          </div>

          <div className="flex items-center gap-2">
            <div className="flex gap-1 rounded-xl bg-gray-100 p-1">
              {FILTERS.map((f) => (
                <button
                  key={f.value}
                  type="button"
                  onClick={() => setFilter(f.value)}
                  className={`rounded-lg px-3 py-1 text-xs font-medium transition ${
                    filter === f.value
                      ? "bg-white text-gray-800 shadow-sm"
                      : "text-gray-500 hover:text-gray-700"
                  }`}
                >
                  {f.label}
                </button>
              ))}
            </div>

            <button
              type="button"
              onClick={refresh}
              disabled={loading}
              className="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium
                text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
            >
              Refresh
            </button>
          </div>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead className="bg-gray-50 text-xs text-gray-500 uppercase">
              <tr>
                <th className="px-5 py-3">Akun</th>
                <th className="px-5 py-3">Perusahaan / Penanggung jawab</th>
                <th className="px-5 py-3">Alasan</th>
                <th className="px-5 py-3">Diajukan</th>
                <th className="px-5 py-3">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y">
              {loading && (
                <tr>
                  <td colSpan={5} className="px-5 py-8 text-center text-gray-400">
                    Memuat...
                  </td>
                </tr>
              )}

              {!loading && tampil.length === 0 && (
                <tr>
                  <td colSpan={5} className="px-5 py-8 text-center text-gray-400">
                    Belum ada permintaan
                  </td>
                </tr>
              )}

              {!loading &&
                tampil.map((p) => (
                  <tr key={p.kd_permintaan} className="align-top">
                    <td className="px-5 py-3">
                      <p className="font-medium text-gray-800">{p.user_name}</p>
                      <p className="text-xs text-gray-400">
                        {p.kd_permintaan} · {p.level_user ?? "-"}
                      </p>
                    </td>
                    <td className="px-5 py-3">
                      <p className="text-gray-700">{p.perusahaan ?? "-"}</p>
                      <p className="text-xs text-gray-500">
                        {p.penanggung_jawab
                          ? `${p.penanggung_jawab.nama_lengkap} · ${p.penanggung_jawab.nomor_induk}`
                          : "-"}
                      </p>
                    </td>
                    <td className="max-w-xs px-5 py-3">
                      <p className="text-gray-700">{p.alasan}</p>
                      <p className="text-xs text-gray-400">
                        Berlaku {p.masa_berlaku_hari} hari sejak disetujui
                      </p>
                    </td>
                    <td className="px-5 py-3 text-gray-700">{formatTanggal(p.tgl_input)}</td>
                    <td className="px-5 py-3">
                      <span
                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                        ${BADGE[p.status]}`}
                      >
                        {LABEL[p.status]}
                      </span>
                      {p.status === "DISETUJUI" && (
                        <p className="mt-0.5 text-xs text-gray-400">
                          oleh {p.diputuskan_oleh ?? "-"} · {formatTanggal(p.tgl_putusan)}
                          {p.berlaku_sampai && ` · s/d ${formatTanggal(p.berlaku_sampai)}`}
                        </p>
                      )}
                      {p.status === "DITOLAK" && (
                        <>
                          <p className="mt-0.5 text-xs text-gray-400">
                            oleh {p.diputuskan_oleh ?? "-"} · {formatTanggal(p.tgl_putusan)}
                          </p>
                          {p.catatan_putusan && (
                            <p className="mt-0.5 text-xs text-red-500">{p.catatan_putusan}</p>
                          )}
                        </>
                      )}
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
