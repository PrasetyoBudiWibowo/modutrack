"use client";

import { useRef, useState } from "react";
import {
  CheckCircle2,
  Download,
  FileSpreadsheet,
  LoaderCircle,
  Users,
  Upload,
  XCircle,
} from "lucide-react";
import Swal from "sweetalert2";
import {
  commitImportDepartemen,
  downloadTemplateImportDepartemen,
  previewImportDepartemen,
  type HasilPreviewDepartemen,
} from "@/service/import/importDepartemenService";
import { getErrorMessage } from "@/src/lib/errorMessage";

export default function CardImportDepartemen() {
  const inputRef = useRef<HTMLInputElement>(null);
  const [file, setFile] = useState<File | null>(null);
  const [hasil, setHasil] = useState<HasilPreviewDepartemen | null>(null);
  const [loadingTemplate, setLoadingTemplate] = useState(false);
  const [loadingPreview, setLoadingPreview] = useState(false);
  const [loadingImport, setLoadingImport] = useState(false);

  const reset = () => {
    setFile(null);
    setHasil(null);
    if (inputRef.current) inputRef.current.value = "";
  };

  const handleTemplate = async () => {
    try {
      setLoadingTemplate(true);

      const blob = await downloadTemplateImportDepartemen();
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = "template-import-departemen.xlsx";
      link.click();
      URL.revokeObjectURL(url);
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: getErrorMessage(error),
      });
    } finally {
      setLoadingTemplate(false);
    }
  };

  const handlePilihFile = async (selected: File | null) => {
    setHasil(null);
    setFile(selected);

    if (!selected) return;

    try {
      setLoadingPreview(true);

      const result = await previewImportDepartemen(selected);

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        reset();
        return;
      }

      setHasil(result.data);
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: getErrorMessage(error),
      });
      reset();
    } finally {
      setLoadingPreview(false);
    }
  };

  const handleImport = async () => {
    if (!file || !hasil) return;

    const konfirmasi = await Swal.fire({
      icon: "question",
      title: "Import data departemen?",
      text: `${hasil.valid} departemen akan ditambahkan ke sistem.`,
      showCancelButton: true,
      confirmButtonText: "Ya, import",
      cancelButtonText: "Batal",
    });

    if (!konfirmasi.isConfirmed) return;

    try {
      setLoadingImport(true);

      const result = await commitImportDepartemen(file);

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: result.message,
        timer: 2000,
        showConfirmButton: false,
      });

      reset();
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: getErrorMessage(error),
      });
    } finally {
      setLoadingImport(false);
    }
  };

  const semuaValid = hasil !== null && hasil.invalid === 0 && hasil.total > 0;

  return (
    <div className="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
      <div className="flex items-start gap-4">
        <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-500">
          <Users size={24} />
        </div>

        <div className="min-w-0 flex-1">
          <h2 className="font-semibold text-gray-800">Import Departemen</h2>
          <p className="mt-1 text-sm text-gray-500">
            Tambahkan banyak departemen dan sub-departemen sekaligus dari file
            Excel. Cukup isi nama, kode dibuat otomatis. Data diperiksa dulu,
            dan baru masuk ke sistem setelah Anda konfirmasi.
          </p>
        </div>
      </div>

      <div className="mt-4 flex flex-wrap items-center gap-3">
        <button
          onClick={handleTemplate}
          disabled={loadingTemplate}
          className="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
          {loadingTemplate ? (
            <LoaderCircle size={16} className="animate-spin" />
          ) : (
            <Download size={16} />
          )}
          Unduh Template
        </button>

        <input
          ref={inputRef}
          type="file"
          accept=".xlsx"
          className="hidden"
          onChange={(e) => handlePilihFile(e.target.files?.[0] ?? null)}
        />

        <button
          onClick={() => inputRef.current?.click()}
          disabled={loadingPreview || loadingImport}
          className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600 disabled:opacity-50">
          {loadingPreview ? (
            <LoaderCircle size={16} className="animate-spin" />
          ) : (
            <Upload size={16} />
          )}
          {loadingPreview ? "Memeriksa..." : "Pilih File Excel"}
        </button>

        {file && (
          <span className="inline-flex items-center gap-1.5 text-sm text-gray-600">
            <FileSpreadsheet size={16} className="text-green-600" />
            {file.name}
          </span>
        )}
      </div>

      {hasil && (
        <div className="mt-5 space-y-3">
          <div className="flex flex-wrap items-center gap-4 text-sm">
            <span className="text-gray-600">{hasil.total} baris</span>
            <span className="inline-flex items-center gap-1 text-green-700">
              <CheckCircle2 size={16} />
              {hasil.valid} valid
            </span>
            <span
              className={`inline-flex items-center gap-1 ${
                hasil.invalid > 0 ? "text-red-600" : "text-gray-400"
              }`}>
              <XCircle size={16} />
              {hasil.invalid} bermasalah
            </span>
          </div>

          <div className="max-h-80 overflow-auto rounded-xl border border-gray-200">
            <table className="w-full text-left text-sm">
              <thead className="sticky top-0 bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                  <th className="px-3 py-2">Baris</th>
                  <th className="px-3 py-2">Perusahaan</th>
                  <th className="px-3 py-2">Divisi</th>
                  <th className="px-3 py-2">Nama Departemen</th>
                  <th className="px-3 py-2">Induk</th>
                  <th className="px-3 py-2">Hasil</th>
                </tr>
              </thead>
              <tbody>
                {hasil.rows.map((r) => (
                  <tr
                    key={r.baris}
                    className={`border-t border-gray-100 ${
                      r.valid ? "" : "bg-red-50/60"
                    }`}>
                    <td className="px-3 py-2 text-gray-500">{r.baris}</td>
                    <td className="px-3 py-2">{r.nama_perusahaan}</td>
                    <td className="px-3 py-2">{r.nama_divisi || "-"}</td>
                    <td className="px-3 py-2">{r.nama_departemen}</td>
                    <td className="px-3 py-2">{r.nama_induk || "-"}</td>
                    <td className="px-3 py-2">
                      {r.valid ? (
                        <span className="text-green-700">OK</span>
                      ) : (
                        <span className="text-red-600">
                          {r.pesan.join("; ")}
                        </span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {!semuaValid && (
            <p className="text-sm text-red-600">
              Perbaiki baris yang bermasalah di file Excel, lalu pilih file
              lagi. Import hanya bisa dilakukan jika semua baris valid.
            </p>
          )}

          <div className="flex justify-end gap-3">
            <button
              onClick={reset}
              disabled={loadingImport}
              className="rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
              Batal
            </button>
            <button
              onClick={handleImport}
              disabled={!semuaValid || loadingImport}
              className="inline-flex items-center gap-2 rounded-xl bg-[#16a34a] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#15803d] disabled:cursor-not-allowed disabled:opacity-50">
              {loadingImport && (
                <LoaderCircle size={16} className="animate-spin" />
              )}
              {loadingImport ? "Mengimpor..." : "Import Sekarang"}
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
