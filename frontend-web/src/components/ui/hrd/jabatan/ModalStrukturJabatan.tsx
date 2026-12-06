"use client";

import { useMemo } from "react";
import ModalShell from "@/src/components/ui/common/ModalShell";
import type { Jabatan } from "@/service/hrd/jabatanService";
import { flattenTree, rantaiAtasan } from "@/src/lib/jabatanTree";

interface Props {
  item: Jabatan;
  semua: Jabatan[];
  onClose: () => void;
}

function BarisStruktur({
  jabatan,
  kedalaman,
  sorot,
}: {
  jabatan: Jabatan;
  kedalaman: number;
  sorot?: boolean;
}) {
  const aktif = jabatan.status === "AKTIF";

  return (
    <div
      className={`flex flex-wrap items-center gap-2 rounded-lg px-3 py-2 text-sm ${
        sorot
          ? "border border-blue-300 bg-blue-50"
          : "border border-transparent"
      }`}
      style={{ marginLeft: kedalaman * 20 }}>
      <span
        className={`font-medium ${
          aktif ? "text-gray-800" : "text-gray-400 line-through"
        }`}>
        {jabatan.nama_jabatan}
      </span>
      <span className="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-600">
        {jabatan.kode}
      </span>
      {jabatan.nama_level && (
        <span className="rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-700">
          {jabatan.nama_level} ({jabatan.urutan_level})
        </span>
      )}
      {!aktif && (
        <span className="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
          Nonaktif
        </span>
      )}
    </div>
  );
}

export default function ModalStrukturJabatan({ item, semua, onClose }: Props) {
  const atas = useMemo(
    () => rantaiAtasan(semua, item.kd_jabatan),
    [semua, item],
  );
  const bawahan = useMemo(
    () => flattenTree(semua, item.kd_jabatan, 0),
    [semua, item],
  );

  const langsung = bawahan.filter((n) => n.level === 0).length;

  return (
    <ModalShell
      title="Struktur Jabatan"
      subtitle={`${item.nama_jabatan} · ${item.nama_perusahaan ?? "-"}`}
      maxWidth="max-w-xl"
      onClose={onClose}
      footer={
        <button
          onClick={onClose}
          className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100">
          Tutup
        </button>
      }>
      <div className="space-y-4">
        <p className="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
          {atas.length === 0
            ? "Jabatan ini berada di tingkat atas (tidak punya atasan)."
            : `Ada ${atas.length} tingkat atasan di atas jabatan ini.`}{" "}
          {bawahan.length === 0
            ? "Tidak punya bawahan."
            : `Membawahi ${langsung} jabatan langsung, ${bawahan.length} jabatan seluruhnya.`}
        </p>

        <div>
          <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">
            Di atas
          </p>
          {atas.length === 0 ? (
            <p className="px-3 py-2 text-sm text-gray-400">Tidak ada atasan</p>
          ) : (
            atas.map((j, i) => (
              <BarisStruktur key={j.kd_jabatan} jabatan={j} kedalaman={i} />
            ))
          )}
        </div>

        <div>
          <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">
            Jabatan ini
          </p>
          <BarisStruktur jabatan={item} kedalaman={atas.length} sorot />
        </div>

        <div>
          <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">
            Di bawah
          </p>
          {bawahan.length === 0 ? (
            <p className="px-3 py-2 text-sm text-gray-400">Tidak ada bawahan</p>
          ) : (
            bawahan.map((n) => (
              <BarisStruktur
                key={n.item.kd_jabatan}
                jabatan={n.item}
                kedalaman={atas.length + 1 + n.level}
              />
            ))
          )}
        </div>
      </div>
    </ModalShell>
  );
}
