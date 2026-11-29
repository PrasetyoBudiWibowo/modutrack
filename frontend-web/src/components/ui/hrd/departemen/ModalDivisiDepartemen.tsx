"use client";

import { useMemo, useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import {
  updateDivisiDepartemen,
  type Departemen,
  type OpsiDivisi,
} from "@/service/hrd/departemenService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";

interface Props {
  item: Departemen;
  divisiOptions: OpsiDivisi[];
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalDivisiDepartemen({
  item,
  divisiOptions,
  onClose,
  onSuccess,
}: Props) {
  const [kdDivisi, setKdDivisi] = useState("");
  const [lepasDivisi, setLepasDivisi] = useState(false);
  const [tgl, setTgl] = useState(todayLocal());
  const [alasan, setAlasan] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  const pilihan = useMemo(
    () =>
      divisiOptions
        .filter(
          (d) =>
            d.kd_perusahaan === item.kd_perusahaan &&
            d.status === "AKTIF" &&
            d.kd_divisi !== item.kd_divisi,
        )
        .sort((a, b) => a.nama_divisi.localeCompare(b.nama_divisi)),
    [divisiOptions, item],
  );

  const handleSave = async () => {
    if (!lepasDivisi && !kdDivisi) {
      setError("Divisi baru harus dipilih");
      return;
    }

    try {
      setLoading(true);

      const result = await updateDivisiDepartemen(item.kd_departemen, {
        kd_divisi: lepasDivisi ? "" : kdDivisi,
        tgl_berlaku: tgl,
        alasan,
      });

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

      onClose();
      onSuccess();
    } catch (err) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(err) });
    } finally {
      setLoading(false);
    }
  };

  return (
    <ModalShell
      title="Pindahkan ke Divisi Lain"
      subtitle={item.nama_departemen}
      onClose={onClose}
      footer={
        <>
          <button
            onClick={onClose}
            disabled={loading}
            className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
            Batal
          </button>
          <button
            onClick={handleSave}
            disabled={loading}
            className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed disabled:opacity-50">
            {loading && <LoaderCircle size={16} className="animate-spin" />}
            {loading ? "Memproses..." : "Pindahkan"}
          </button>
        </>
      }>
      <div className="space-y-4">
        <p className="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
          Saat ini{" "}
          {item.nama_divisi ? (
            <>
              di divisi{" "}
              <span className="font-medium text-gray-800">
                {item.nama_divisi}
              </span>
            </>
          ) : (
            "belum memiliki divisi"
          )}
          . Seluruh sub-departemen ikut pindah. Hanya bisa dipindahkan ke divisi
          di dalam perusahaan yang sama.
        </p>

        {item.kd_divisi !== null && (
          <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
            <input
              type="checkbox"
              checked={lepasDivisi}
              onChange={(e) => {
                setLepasDivisi(e.target.checked);
                setError("");
              }}
              className="h-4 w-4"
            />
            Lepas dari divisi (tanpa divisi)
          </label>
        )}

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Divisi baru{" "}
            {!lepasDivisi && <span className="text-red-500">*</span>}
          </label>
          <SearchSelect
            id="departemen-divisi-baru"
            options={pilihan.map((d) => ({
              value: d.kd_divisi,
              label: `${d.nama_divisi} [${d.kode}]`,
            }))}
            value={kdDivisi}
            onChange={(v) => {
              setKdDivisi(v);
              setError("");
            }}
            disabled={lepasDivisi}
            invalid={!!error}
            placeholder="-- Pilih divisi --"
          />
          {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
        </div>

        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Berlaku mulai
            </label>
            <input
              type="date"
              value={tgl}
              onChange={(e) => setTgl(e.target.value)}
              className="w-full rounded-lg border border-gray-300 px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400"
            />
          </div>

          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Alasan
            </label>
            <input
              type="text"
              value={alasan}
              maxLength={500}
              onChange={(e) => setAlasan(e.target.value)}
              className="w-full rounded-lg border border-gray-300 px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400"
            />
          </div>
        </div>
      </div>
    </ModalShell>
  );
}
