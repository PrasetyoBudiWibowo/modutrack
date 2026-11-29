"use client";

import { useEffect, useState } from "react";
import { LoaderCircle } from "lucide-react";
import ModalShell from "@/src/components/ui/common/ModalShell";
import {
  getRiwayatDepartemen,
  type Departemen,
  type RiwayatDepartemen,
} from "@/service/hrd/departemenService";
import { formatTanggal } from "@/src/lib/format";

interface Props {
  item: Departemen;
  onClose: () => void;
}

const LABEL: Record<string, string> = {
  kode: "Kode",
  nama_departemen: "Nama departemen",
  keterangan: "Keterangan",
  nama_induk: "Induk",
  nama_divisi: "Divisi",
  status: "Status",
};

const tampil = (v: unknown): string =>
  v === null || v === undefined || v === "" ? "(kosong)" : String(v);

export default function ModalRiwayatDepartemen({ item, onClose }: Props) {
  const [rows, setRows] = useState<RiwayatDepartemen[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let aktif = true;

    getRiwayatDepartemen(item.kd_departemen)
      .then((res) => aktif && setRows(res.data ?? []))
      .catch(console.error)
      .finally(() => aktif && setLoading(false));

    return () => {
      aktif = false;
    };
  }, [item.kd_departemen]);

  return (
    <ModalShell
      title="Riwayat Perubahan"
      subtitle={item.nama_departemen}
      maxWidth="max-w-xl"
      onClose={onClose}
      footer={
        <button
          onClick={onClose}
          className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100">
          Tutup
        </button>
      }>
      {loading ? (
        <div className="flex items-center justify-center gap-2 py-10 text-sm text-gray-500">
          <LoaderCircle size={18} className="animate-spin" />
          <span>Memuat riwayat...</span>
        </div>
      ) : rows.length === 0 ? (
        <p className="py-10 text-center text-sm text-gray-500">
          Belum ada riwayat
        </p>
      ) : (
        <div className="space-y-3">
          {rows.map((r, i) => {
            const awal = r.jenis_kode === "DIBUAT";

            // Hanya tampilkan nilai yang benar-benar berubah
            const kunci = Object.keys(r.nama_baru ?? {}).filter(
              (k) => k in LABEL && r.nama_lama?.[k] !== r.nama_baru?.[k],
            );

            return (
              <div
                key={i}
                className="rounded-lg border border-gray-200 p-3 text-sm">
                <div className="flex items-center justify-between gap-3">
                  <span className="font-medium text-gray-800">
                    {r.jenis_nama ?? r.jenis_kode}
                  </span>
                  <span className="text-xs text-gray-400">
                    Berlaku {formatTanggal(r.tgl_berlaku)}
                  </span>
                </div>

                {awal ? (
                  <p className="mt-1 text-gray-600">
                    Dibuat dengan nama {tampil(r.nama_baru?.nama_departemen)},
                    kode {tampil(r.nama_baru?.kode)}, di{" "}
                    {tampil(r.nama_baru?.nama_perusahaan)}
                    {r.nama_baru?.nama_divisi
                      ? `, divisi ${String(r.nama_baru.nama_divisi)}`
                      : ""}
                    .
                  </p>
                ) : (
                  <ul className="mt-2 space-y-1">
                    {kunci.map((k) => (
                      <li key={k} className="text-gray-600">
                        <span className="text-gray-500">{LABEL[k]}:</span>{" "}
                        {tampil(r.nama_lama?.[k])}{" "}
                        <span className="text-gray-400">→</span>{" "}
                        <span className="font-medium text-gray-800">
                          {tampil(r.nama_baru?.[k])}
                        </span>
                      </li>
                    ))}
                  </ul>
                )}

                {r.alasan && (
                  <p className="mt-2 text-gray-600">Alasan: {r.alasan}</p>
                )}

                <p className="mt-2 border-t border-gray-100 pt-2 text-xs text-gray-400">
                  Dicatat oleh {r.dicatat_oleh} · {r.dicatat_pada}
                </p>
              </div>
            );
          })}
        </div>
      )}
    </ModalShell>
  );
}
