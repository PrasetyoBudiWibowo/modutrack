"use client";

import { useState } from "react";
import { FileSpreadsheet, FileText, LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import {
  downloadExcelDepartemen,
  downloadPdfDepartemen,
  type FormatExportDepartemen,
} from "@/service/export/exportDepartemenService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { simpanBlob } from "@/src/lib/downloadFile";

interface Props {
  jenis: "excel" | "pdf";
  kdPerusahaan: string;
  kdDivisi: string;
  tampilNonaktif: boolean;
  onClose: () => void;
}

const PILIHAN: {
  value: FormatExportDepartemen;
  judul: string;
  deskripsi: string;
}[] = [
  {
    value: "terpisah",
    judul: "Terpisah per perusahaan",
    deskripsi:
      "Setiap perusahaan punya tabel sendiri, lengkap dengan jumlah departemen per perusahaan.",
  },
  {
    value: "gabung",
    judul: "Digabung",
    deskripsi:
      "Semua perusahaan dalam satu tabel dengan kolom Perusahaan, nomor berlanjut.",
  },
];

export default function ModalExportDepartemen({
  jenis,
  kdPerusahaan,
  kdDivisi,
  tampilNonaktif,
  onClose,
}: Props) {
  const [format, setFormat] = useState<FormatExportDepartemen>("terpisah");
  const [loading, setLoading] = useState(false);

  const labelJenis = jenis === "excel" ? "Excel" : "PDF";

  const handleUnduh = async () => {
    try {
      setLoading(true);

      const params = {
        kd_perusahaan: kdPerusahaan,
        kd_divisi: kdDivisi,
        tampil_nonaktif: tampilNonaktif,
        format,
      };

      const blob =
        jenis === "excel"
          ? await downloadExcelDepartemen(params)
          : await downloadPdfDepartemen(params);

      const akhiran = format === "gabung" ? "-gabung" : "";
      const ekstensi = jenis === "excel" ? "xlsx" : "pdf";

      simpanBlob(blob, `daftar-departemen${akhiran}.${ekstensi}`);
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
    <ModalShell
      title={`Unduh ${labelJenis}`}
      subtitle="Pilih bentuk laporan yang ingin diunduh."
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
            onClick={handleUnduh}
            disabled={loading}
            className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed disabled:opacity-50">
            {loading ? (
              <LoaderCircle size={16} className="animate-spin" />
            ) : jenis === "excel" ? (
              <FileSpreadsheet size={16} />
            ) : (
              <FileText size={16} />
            )}
            {loading ? "Mengunduh..." : "Unduh"}
          </button>
        </>
      }>
      <div className="space-y-3">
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
              name="format-export-departemen"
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
    </ModalShell>
  );
}
