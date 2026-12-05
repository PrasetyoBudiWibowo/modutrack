"use client";

import { useEffect, useMemo, useState } from "react";
import { LoaderCircle } from "lucide-react";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import {
  getRiwayatPengaturanKeamanan,
  type RiwayatPengaturanKeamananItem,
} from "@/service/keamanan/kelolaPengaturanKeamananService";
import { formatRibuan } from "@/src/lib/formatAngka";

interface Props {
  onClose: () => void;
}

const tampilNilai = (tipe: "ANGKA" | "YA_TIDAK", nilai: string): string => {
  if (tipe === "YA_TIDAK") return nilai === "YA" ? "Ya" : "Tidak";
  return formatRibuan(nilai);
};

export default function ModalRiwayatPengaturanKeamanan({ onClose }: Props) {
  const [items, setItems] = useState<RiwayatPengaturanKeamananItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [filterKunci, setFilterKunci] = useState("");

  useEffect(() => {
    let active = true;

    getRiwayatPengaturanKeamanan()
      .then((res) => active && setItems(res.data ?? []))
      .catch(console.error)
      .finally(() => active && setLoading(false));

    return () => {
      active = false;
    };
  }, []);

  const opsiPengaturan = useMemo(() => {
    const unik = new Map<string, string>();
    items.forEach((r) => unik.set(r.kunci, r.judul));
    return Array.from(unik, ([value, label]) => ({ value, label }));
  }, [items]);

  const tampil = useMemo(
    () => (filterKunci ? items.filter((r) => r.kunci === filterKunci) : items),
    [items, filterKunci],
  );

  return (
    <ModalShell
      title="Riwayat Perubahan Pengaturan"
      subtitle="200 perubahan terakhir"
      onClose={onClose}
      maxWidth="max-w-2xl"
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
      ) : items.length === 0 ? (
        <p className="py-10 text-center text-sm text-gray-500">
          Belum ada perubahan pengaturan
        </p>
      ) : (
        <div className="space-y-4">
          <SearchSelect
            id="filter-riwayat-pengaturan-keamanan"
            options={opsiPengaturan}
            value={filterKunci}
            onChange={setFilterKunci}
            placeholder="Semua pengaturan"
          />

          <div className="space-y-3">
            {tampil.map((r) => (
              <div
                key={r.id_riwayat}
                className="rounded-lg border border-gray-200 p-3 text-sm">
                <p className="font-medium text-gray-800">{r.judul}</p>
                <p className="mt-1 text-gray-700">
                  <span className="rounded bg-gray-100 px-2 py-0.5">
                    {tampilNilai(r.tipe, r.nilai_lama)}
                  </span>
                  <span className="mx-2 text-gray-400">→</span>
                  <span className="rounded bg-blue-50 px-2 py-0.5 text-blue-700">
                    {tampilNilai(r.tipe, r.nilai_baru)}
                  </span>
                </p>
                <p className="mt-1 text-xs text-gray-400">
                  {r.tgl_input.slice(0, 10)} {r.waktu_input.slice(0, 8)} ·{" "}
                  {r.user_input}
                  {r.alamat_device ? ` · ${r.alamat_device}` : ""}
                  {r.device ? ` · ${r.device}` : ""}
                </p>
              </div>
            ))}

            {tampil.length === 0 && (
              <p className="py-6 text-center text-sm text-gray-500">
                Tidak ada riwayat untuk pengaturan ini
              </p>
            )}
          </div>
        </div>
      )}
    </ModalShell>
  );
}
