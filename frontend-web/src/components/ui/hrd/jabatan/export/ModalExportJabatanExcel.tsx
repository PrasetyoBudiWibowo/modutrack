"use client";

import { useState } from "react";
import axios from "axios";
import { FileSpreadsheet, LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import type { Jabatan, OpsiPerusahaan } from "@/service/hrd/jabatanService";
import { downloadExcelJabatan } from "@/service/export/exportJabatanService";
import { simpanBlob } from "@/src/lib/downloadFile";
import { todayLocal } from "@/src/lib/format";
import { getErrorMessage } from "@/src/lib/errorMessage";
import PilihanExportJabatan from "./PilihanExportJabatan";
import {
  OPSI_AWAL,
  buatParamsExport,
  hitungJumlahBaris,
  kurangPilihan,
  type OpsiExportJabatan,
  type PilihanBentuk,
} from "./opsiExportJabatan";

interface Props {
  semua: Jabatan[]; // seluruh jabatan yang bisa dilihat pengguna
  tampil: Jabatan[]; // jabatan yang sedang tampil di layar (setelah filter dan pencarian)
  deskripsiTampilan: string; // ringkasan filter yang sedang aktif
  perusahaan: OpsiPerusahaan[];
  onClose: () => void;
}

const PILIHAN_BENTUK: PilihanBentuk[] = [
  {
    nilai: "datar",
    judul: "Daftar datar",
    info: "Satu sheet. Kolom awal sama dengan template import.",
  },
  {
    nilai: "per-perusahaan",
    judul: "Satu sheet per perusahaan",
    info: "Tiap perusahaan di sheet sendiri, diberi nama kode cabang.",
  },
  {
    nilai: "pohon",
    judul: "Susunan pohon",
    info: "Nama jabatan menjorok sesuai tingkatnya, ada kolom Tingkat.",
  },
];

export default function ModalExportJabatanExcel({
  semua,
  tampil,
  deskripsiTampilan,
  perusahaan,
  onClose,
}: Props) {
  const [opsi, setOpsi] = useState<OpsiExportJabatan>(OPSI_AWAL);
  const [loading, setLoading] = useState(false);

  const jumlahBaris = hitungJumlahBaris(semua, tampil, opsi);

  const handleExport = async () => {
    try {
      setLoading(true);

      const blob = await downloadExcelJabatan(
        buatParamsExport(opsi, tampil, deskripsiTampilan),
      );

      simpanBlob(
        blob,
        `jabatan-${opsi.cakupan}-${opsi.bentuk}-${todayLocal()}.xlsx`,
      );
      onClose();
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text:
          error instanceof Error && !axios.isAxiosError(error)
            ? error.message
            : getErrorMessage(error),
      });
    } finally {
      setLoading(false);
    }
  };

  return (
    <ModalShell
      title="Export Jabatan ke Excel"
      subtitle="Hasilnya berupa file Excel (.xlsx)"
      maxWidth="max-w-2xl"
      onClose={onClose}
      footer={
        <>
          <span className="mr-auto text-sm text-gray-500">
            {jumlahBaris} jabatan akan diexport
          </span>
          <button
            onClick={onClose}
            disabled={loading}
            className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
            Batal
          </button>
          <button
            onClick={handleExport}
            disabled={loading || kurangPilihan(opsi) || jumlahBaris === 0}
            className="inline-flex items-center gap-2 rounded-lg bg-[#16a34a] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#15803d] disabled:cursor-not-allowed disabled:opacity-50">
            {loading ? (
              <LoaderCircle size={16} className="animate-spin" />
            ) : (
              <FileSpreadsheet size={16} />
            )}
            {loading ? "Membuat file..." : "Export Excel"}
          </button>
        </>
      }>
      <PilihanExportJabatan
        semua={semua}
        deskripsiTampilan={deskripsiTampilan}
        perusahaan={perusahaan}
        opsi={opsi}
        pilihanBentuk={PILIHAN_BENTUK}
        onChange={(perubahan) => setOpsi((prev) => ({ ...prev, ...perubahan }))}
      />
    </ModalShell>
  );
}
