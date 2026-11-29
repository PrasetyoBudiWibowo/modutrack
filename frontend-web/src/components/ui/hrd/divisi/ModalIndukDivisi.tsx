"use client";

import { useMemo, useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import { updateIndukDivisi, type Divisi } from "@/service/hrd/divisiService";
import { descendantIds, flattenTree, labelPohon } from "@/src/lib/divisiTree";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";

interface Props {
  item: Divisi;
  semua: Divisi[];
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalIndukDivisi({
  item,
  semua,
  onClose,
  onSuccess,
}: Props) {
  const [kdInduk, setKdInduk] = useState("");
  const [tingkatAtas, setTingkatAtas] = useState(false);
  const [tgl, setTgl] = useState(todayLocal());
  const [alasan, setAlasan] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  const indukSekarang = semua.find((d) => d.kd_divisi === item.kd_induk);

  const pilihan = useMemo(() => {
    const dikecualikan = new Set([
      item.kd_divisi,
      ...descendantIds(semua, item.kd_divisi),
    ]);

    return flattenTree(
      semua.filter((d) => d.kd_perusahaan === item.kd_perusahaan),
    ).filter(
      (n) =>
        n.item.status === "AKTIF" &&
        !dikecualikan.has(n.item.kd_divisi) &&
        n.item.kd_divisi !== item.kd_induk,
    );
  }, [semua, item]);

  const handleSave = async () => {
    if (!tingkatAtas && !kdInduk) {
      setError("Induk baru harus dipilih");
      return;
    }

    try {
      setLoading(true);

      const result = await updateIndukDivisi(item.kd_divisi, {
        kd_induk: tingkatAtas ? "" : kdInduk,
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
      title="Pindahkan Divisi"
      subtitle={item.nama_divisi}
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
          {indukSekarang ? (
            <>
              di bawah{" "}
              <span className="font-medium text-gray-800">
                {indukSekarang.nama_divisi}
              </span>
            </>
          ) : (
            "berada di tingkat atas"
          )}
          . Seluruh sub-divisi ikut pindah. Divisi hanya bisa dipindahkan di
          dalam perusahaan yang sama.
        </p>

        {item.kd_induk !== null && (
          <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
            <input
              type="checkbox"
              checked={tingkatAtas}
              onChange={(e) => {
                setTingkatAtas(e.target.checked);
                setError("");
              }}
              className="h-4 w-4"
            />
            Jadikan divisi tingkat atas (tanpa induk)
          </label>
        )}

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Induk baru {!tingkatAtas && <span className="text-red-500">*</span>}
          </label>
          <SearchSelect
            id="divisi-induk-baru"
            options={pilihan.map((n) => ({
              value: n.item.kd_divisi,
              label: labelPohon(n),
            }))}
            value={kdInduk}
            onChange={(v) => {
              setKdInduk(v);
              setError("");
            }}
            disabled={tingkatAtas}
            invalid={!!error}
            placeholder="-- Pilih induk --"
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
              onChange={(e) => setAlasan(e.target.value.toUpperCase())}
              className="w-full rounded-lg border border-gray-300 px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400"
            />
          </div>
        </div>
      </div>
    </ModalShell>
  );
}
