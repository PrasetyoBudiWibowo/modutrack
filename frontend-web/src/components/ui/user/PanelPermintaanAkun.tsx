"use client";

import { useCallback, useEffect, useMemo, useState } from "react";
import { Check, FileText, X } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import TampilPasswordSementara from "@/src/components/ui/user/TampilPasswordSementara";
import {
  getPermintaan,
  setujuiPermintaan,
  tolakPermintaan,
  type PermintaanAkun,
  type PersetujuanHasil,
  type StatusPermintaan,
} from "@/service/user/userPermintaanService";
import { bukaBuktiUser } from "@/service/user/userBaruService";
import { formatTanggal } from "@/src/lib/userStatus";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  /** Dipanggil setelah ada putusan, agar daftar user ikut dimuat ulang */
  onChanged: () => void;
  /** Dilaporkan ke halaman untuk lencana jumlah pada tab */
  onJumlahMenunggu: (jumlah: number) => void;
}

type Filter = "MENUNGGU" | "DISETUJUI" | "DITOLAK" | "SEMUA";

const FILTERS: { value: Filter; label: string }[] = [
  { value: "MENUNGGU", label: "Menunggu" },
  { value: "DISETUJUI", label: "Disetujui" },
  { value: "DITOLAK", label: "Ditolak" },
  { value: "SEMUA", label: "Semua" },
];

const BADGE: Record<StatusPermintaan, string> = {
  MENUNGGU: "bg-yellow-100 text-yellow-800",
  DISETUJUI: "bg-green-100 text-green-700",
  DITOLAK: "bg-red-100 text-red-700",
};

const LABEL: Record<StatusPermintaan, string> = {
  MENUNGGU: "Menunggu",
  DISETUJUI: "Disetujui",
  DITOLAK: "Ditolak",
};

export default function PanelPermintaanAkun({ onChanged, onJumlahMenunggu }: Props) {
  const [items, setItems] = useState<PermintaanAkun[]>([]);
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState<Filter>("MENUNGGU");
  const [hasil, setHasil] = useState<PersetujuanHasil | null>(null);
  const [sibuk, setSibuk] = useState<string | null>(null);

  const load = useCallback(async () => {
    try {
      setLoading(true);
      const res = await getPermintaan();
      const data: PermintaanAkun[] = res.data ?? [];
      setItems(data);
      onJumlahMenunggu(data.filter((p) => p.status === "MENUNGGU").length);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, [onJumlahMenunggu]);

  useEffect(() => {
    load();
  }, [load]);

  const tampil = useMemo(
    () => (filter === "SEMUA" ? items : items.filter((p) => p.status === filter)),
    [items, filter],
  );

  const lihatBukti = (p: PermintaanAkun) =>
    bukaBuktiUser(p.kd_user).catch((error) =>
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(error) }),
    );

  const setujui = async (p: PermintaanAkun) => {
    const konfirmasi = await Swal.fire({
      title: "Setujui permintaan akun?",
      html: `Akun <b>${p.user_name}</b> akan aktif dan berlaku <b>${p.masa_berlaku_hari} hari</b> sejak hari ini.<br/>Sandi sementara dibuat otomatis dan hanya tampil sekali.`,
      icon: "question",
      showCancelButton: true,
      confirmButtonText: "Setujui",
      cancelButtonText: "Batal",
    });

    if (!konfirmasi.isConfirmed) return;

    try {
      setSibuk(p.kd_permintaan);
      const result = await setujuiPermintaan(p.kd_permintaan);

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      setHasil(result.data as PersetujuanHasil);
    } catch (error) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(error) });
    } finally {
      setSibuk(null);
    }
  };

  const tolak = async (p: PermintaanAkun) => {
    const isian = await Swal.fire({
      title: "Tolak permintaan akun?",
      text: `Akun ${p.user_name} tidak akan pernah aktif.`,
      input: "textarea",
      inputLabel: "Alasan penolakan",
      inputAttributes: { maxlength: "500" },
      showCancelButton: true,
      confirmButtonText: "Tolak",
      confirmButtonColor: "#ef4444",
      cancelButtonText: "Batal",
      inputValidator: (v) => (v.trim().length < 5 ? "Alasan minimal 5 karakter" : undefined),
    });

    if (!isian.isConfirmed) return;

    try {
      setSibuk(p.kd_permintaan);
      const result = await tolakPermintaan(p.kd_permintaan, String(isian.value).trim());

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: result.message,
        timer: 1500,
        showConfirmButton: false,
      });

      await load();
      onChanged();
    } catch (error) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(error) });
    } finally {
      setSibuk(null);
    }
  };

  const tutupHasil = async () => {
    setHasil(null);
    await load();
    onChanged();
  };

  return (
    <div className="rounded-2xl border border-gray-200 bg-white shadow-sm">
      {hasil && (
        <ModalShell
          title="Permintaan Disetujui"
          subtitle={`Berlaku sampai ${formatTanggal(hasil.berlaku_sampai)}`}
          onClose={tutupHasil}
          footer={
            <button
              onClick={tutupHasil}
              className="rounded-lg bg-[#3b82f6] px-4 py-2 text-sm font-medium text-white transition
                hover:bg-[#2563eb]"
            >
              Selesai
            </button>
          }
        >
          <TampilPasswordSementara
            userName={hasil.user_name}
            passwordSementara={hasil.password_sementara}
            wajibGanti
          />
        </ModalShell>
      )}

      <div className="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
        <div>
          <h2 className="text-base font-semibold text-gray-800">Permintaan Akun</h2>
          <p className="text-xs text-gray-500">
            Akun tanpa karyawan baru aktif setelah disetujui super admin lain, bukan pembuatnya.
          </p>
        </div>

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
      </div>

      <div className="overflow-x-auto">
        <table className="w-full text-left text-sm">
          <thead className="bg-gray-50 text-xs text-gray-500 uppercase">
            <tr>
              <th className="px-5 py-3">Akun</th>
              <th className="px-5 py-3">Perusahaan / Penanggung jawab</th>
              <th className="px-5 py-3">Alasan</th>
              <th className="px-5 py-3">Dibuat</th>
              <th className="px-5 py-3">Status</th>
              <th className="px-5 py-3">Aksi</th>
            </tr>
          </thead>
          <tbody className="divide-y">
            {loading && (
              <tr>
                <td colSpan={6} className="px-5 py-8 text-center text-gray-400">
                  Memuat...
                </td>
              </tr>
            )}

            {!loading && tampil.length === 0 && (
              <tr>
                <td colSpan={6} className="px-5 py-8 text-center text-gray-400">
                  Tidak ada permintaan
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
                  <td className="px-5 py-3">
                    <p className="text-gray-700">{p.dibuat_oleh ?? "-"}</p>
                    <p className="text-xs text-gray-400">{formatTanggal(p.tgl_input)}</p>
                  </td>
                  <td className="px-5 py-3">
                    <span
                      className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                      ${BADGE[p.status]}`}
                    >
                      {LABEL[p.status]}
                    </span>
                    {p.status !== "MENUNGGU" && (
                      <p className="mt-0.5 text-xs text-gray-400">
                        oleh {p.diputuskan_oleh ?? "-"} · {formatTanggal(p.tgl_putusan)}
                      </p>
                    )}
                    {p.status === "DITOLAK" && p.catatan_putusan && (
                      <p className="mt-0.5 text-xs text-red-500">{p.catatan_putusan}</p>
                    )}
                    {p.status === "DISETUJUI" && p.berlaku_sampai && (
                      <p className="mt-0.5 text-xs text-gray-400">
                        s/d {formatTanggal(p.berlaku_sampai)}
                      </p>
                    )}
                  </td>
                  <td className="px-5 py-3">
                    <div className="flex flex-wrap items-center gap-1">
                      {p.punya_bukti && (
                        <button
                          type="button"
                          onClick={() => lihatBukti(p)}
                          className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs
                            text-blue-600 transition hover:bg-blue-50"
                        >
                          <FileText size={14} />
                          Bukti
                        </button>
                      )}

                      {p.bisa_diputuskan && (
                        <>
                          <button
                            type="button"
                            disabled={sibuk === p.kd_permintaan}
                            onClick={() => setujui(p)}
                            className="inline-flex items-center gap-1 rounded-lg bg-green-600 px-2.5
                              py-1 text-xs font-medium text-white transition hover:bg-green-700
                              disabled:opacity-50"
                          >
                            <Check size={14} />
                            Setujui
                          </button>
                          <button
                            type="button"
                            disabled={sibuk === p.kd_permintaan}
                            onClick={() => tolak(p)}
                            className="inline-flex items-center gap-1 rounded-lg border
                              border-red-300 px-2.5 py-1 text-xs font-medium text-red-600 transition
                              hover:bg-red-50 disabled:opacity-50"
                          >
                            <X size={14} />
                            Tolak
                          </button>
                        </>
                      )}

                      {p.status === "MENUNGGU" && !p.bisa_diputuskan && (
                        <span className="text-xs text-gray-400">Menunggu super admin lain</span>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
