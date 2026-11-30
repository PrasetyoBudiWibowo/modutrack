"use client";

import { useState } from "react";
import { FileSpreadsheet, FileText, LoaderCircle, X } from "lucide-react";
import Swal from "sweetalert2";
import {
  downloadExcelDivisi,
  downloadPdfDivisi,
  type FormatExportDivisi,
} from "@/service/export/exportDivisiService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { simpanBlob } from "@/src/lib/downloadFile";

interface Props {
  jenis: "excel" | "pdf";
  kdPerusahaan: string;
  tampilNonaktif: boolean;
  onClose: () => void;
}

const PILIHAN: {
  value: FormatExportDivisi;
  judul: string;
  deskripsi: string;
}[] = [
  {
    value: "terpisah",
    judul: "Terpisah per perusahaan",
    deskripsi:
      "Setiap perusahaan punya tabel sendiri, lengkap dengan jumlah divisi per perusahaan.",
  },
  {
    value: "gabung",
    judul: "Digabung",
    deskripsi:
      "Semua perusahaan dalam satu tabel dengan kolom Perusahaan, nomor berlanjut.",
  },
];

export default function ModalExportDivisi({
  jenis,
  kdPerusahaan,
  tampilNonaktif,
  onClose,
}: Props) {
  const [format, setFormat] = useState<FormatExportDivisi>("terpisah");
  const [loading, setLoading] = useState(false);

  const labelJenis = jenis === "excel" ? "Excel" : "PDF";

  const handleUnduh = async () => {
    try {
      setLoading(true);

      const params = {
        kd_perusahaan: kdPerusahaan,
        tampil_nonaktif: tampilNonaktif,
        format,
      };

      const blob =
        jenis === "excel"
          ? await downloadExcelDivisi(params)
          : await downloadPdfDivisi(params);

      const akhiran = format === "gabung" ? "-gabung" : "";
      const ekstensi = jenis === "excel" ? "xlsx" : "pdf";

      simpanBlob(blob, `daftar-divisi${akhiran}.${ekstensi}`);
      onClose();
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: getErrorMessage(error),
      });
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div className="flex items-start justify-between gap-4">
          <div className="flex items-center gap-2">
            {jenis === "excel" ? (
              <FileSpreadsheet size={20} className="text-green-600" />
            ) : (
              <FileText size={20} className="text-red-500" />
            )}
            <h2 className="text-lg font-semibold text-gray-800">
              Unduh {labelJenis}
            </h2>
          </div>

          <button
            onClick={onClose}
            disabled={loading}
            className="rounded-lg p-1 text-gray-500 transition hover:bg-gray-100 disabled:opacity-50">
            <X size={18} />
          </button>
        </div>

        <p className="mt-2 text-sm text-gray-500">
          Pilih bentuk laporan yang ingin diunduh.
        </p>

        <div className="mt-4 space-y-3">
          {PILIHAN.map((p) => (
            <label
              key={p.value}
              className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition ${
                format === p.value
                  ? "border-blue-500 bg-blue-50"
                  : "border-gray-200 hover:bg-gray-50"
              }`}>
              <input
                type="radio"
                name="format-export-divisi"
                value={p.value}
                checked={format === p.value}
                onChange={() => setFormat(p.value)}
                className="mt-1 h-4 w-4"
              />
              <span>
                <span className="block text-sm font-medium text-gray-800">
                  {p.judul}
                </span>
                <span className="mt-0.5 block text-xs text-gray-500">
                  {p.deskripsi}
                </span>
              </span>
            </label>
          ))}
        </div>

        <div className="mt-6 flex justify-end gap-3">
          <button
            onClick={onClose}
            disabled={loading}
            className="rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
            Batal
          </button>
          <button
            onClick={handleUnduh}
            disabled={loading}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600 disabled:opacity-50">
            {loading && <LoaderCircle size={16} className="animate-spin" />}
            {loading ? "Mengunduh..." : "Unduh"}
          </button>
        </div>
      </div>
    </div>
  );
}
