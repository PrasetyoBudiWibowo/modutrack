"use client";

import { useMemo, useRef, useState } from "react";
import {
  AlertTriangle,
  CheckCircle2,
  FileSpreadsheet,
  LoaderCircle,
  Upload,
  Users,
  XCircle,
} from "lucide-react";
import Swal from "sweetalert2";
import {
  hasilDariGalat,
  periksaImportKaryawan,
  simpanImportKaryawan,
  type HasilImportKaryawan,
} from "@/service/import/importKaryawanService";
import { getErrorMessage } from "@/src/lib/errorMessage";

export default function CardImportKaryawan() {
  const inputRef = useRef<HTMLInputElement>(null);
  const [file, setFile] = useState<File | null>(null);
  const [hasil, setHasil] = useState<HasilImportKaryawan | null>(null);
  const [tampilSemua, setTampilSemua] = useState(false);
  const [memeriksa, setMemeriksa] = useState(false);
  const [menyimpan, setMenyimpan] = useState(false);

  const reset = () => {
    setFile(null);
    setHasil(null);
    setTampilSemua(false);
    if (inputRef.current) inputRef.current.value = "";
  };

  const handlePilihFile = async (dipilih: File | null) => {
    setHasil(null);
    setTampilSemua(false);
    setFile(dipilih);

    if (!dipilih) return;

    try {
      setMemeriksa(true);

      const balasan = await periksaImportKaryawan(dipilih);

      if (!balasan.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: balasan.message });
        reset();
        return;
      }

      setHasil(balasan.data);
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "File tidak bisa diperiksa",
        text: getErrorMessage(error),
      });
      reset();
    } finally {
      setMemeriksa(false);
    }
  };

  const handleSimpan = async () => {
    if (!file || !hasil) return;

    const konfirmasi = await Swal.fire({
      icon: "question",
      title: `Impor ${hasil.total} karyawan?`,
      text: "Semua karyawan beserta kontrak awalnya akan ditambahkan ke sistem. Periksa sekali lagi bahwa isi file sudah benar.",
      showCancelButton: true,
      confirmButtonText: "Ya, impor",
      cancelButtonText: "Batal",
    });

    if (!konfirmasi.isConfirmed) return;

    try {
      setMenyimpan(true);

      const balasan = await simpanImportKaryawan(file);

      if (!balasan.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: balasan.message });
        return;
      }

      await Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: balasan.message,
        timer: 2500,
        showConfirmButton: false,
      });

      reset();
    } catch (error) {
      // Ada baris yang baru ketahuan salah saat disimpan: tidak ada yang tersimpan, tampilkan rinciannya
      const rincian = hasilDariGalat(error);

      if (rincian) setHasil(rincian);

      Swal.fire({
        icon: "error",
        title: "Tidak ada data yang disimpan",
        text: getErrorMessage(error),
      });
    } finally {
      setMenyimpan(false);
    }
  };

  const semuaValid = hasil !== null && hasil.invalid === 0 && hasil.total > 0;

  const baris = useMemo(() => {
    if (!hasil) return [];
    return tampilSemua ? hasil.rows : hasil.rows.filter((r) => !r.valid);
  }, [hasil, tampilSemua]);

  // Peringatan yang sama di banyak baris (mis. dokumen kontrak belum ada) dirangkum jadi satu
  const peringatan = useMemo(() => {
    const jumlah = new Map<string, number>();

    hasil?.rows.forEach((r) => {
      if (r.valid) {
        r.peringatan.forEach((p) => jumlah.set(p, (jumlah.get(p) ?? 0) + 1));
      }
    });

    return Array.from(jumlah.entries());
  }, [hasil]);

  const ringkasan = (data: Record<string, number>) =>
    Object.entries(data)
      .map(([kode, n]) => `${kode}: ${n}`)
      .join(", ");

  return (
    <div className="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
      <div className="flex items-start gap-4">
        <div
          className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50
            text-blue-500"
        >
          <Users size={24} />
        </div>

        <div className="min-w-0 flex-1">
          <h2 className="font-semibold text-gray-800">Import Karyawan</h2>
          <p className="mt-1 text-sm text-gray-500">
            Jalan darurat untuk mengisi data karyawan awal. Satu baris satu karyawan, lengkap dengan
            kontrak awal dan penempatan. Isi sheet &quot;Karyawan&quot; pada template impor
            karyawan, tanpa mengubah baris judul. Semua baris diperiksa dulu dengan aturan yang sama
            seperti Tambah Karyawan. Jika ada satu baris yang salah, tidak ada data yang disimpan,
            dan Anda cukup memperbaiki file lalu memilihnya lagi.
          </p>
        </div>
      </div>

      <div className="mt-4 flex flex-wrap items-center gap-3">
        <input
          ref={inputRef}
          type="file"
          accept=".xlsx"
          className="hidden"
          onChange={(e) => {
            const dipilih = e.target.files?.[0] ?? null;
            // dikosongkan agar file yang sama (setelah diperbaiki) bisa dipilih lagi
            e.target.value = "";
            handlePilihFile(dipilih);
          }}
        />

        <button
          onClick={() => inputRef.current?.click()}
          disabled={memeriksa || menyimpan}
          className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
            font-medium text-white transition hover:bg-blue-600 disabled:opacity-50"
        >
          {memeriksa ? <LoaderCircle size={16} className="animate-spin" /> : <Upload size={16} />}
          {memeriksa ? "Memeriksa..." : "Pilih File Excel"}
        </button>

        {file && (
          <span className="inline-flex items-center gap-1.5 text-sm text-gray-600">
            <FileSpreadsheet size={16} className="text-green-600" />
            {file.name}
          </span>
        )}

        {memeriksa && (
          <span className="text-sm text-gray-500">
            Memeriksa semua baris, bisa memakan waktu untuk file yang besar.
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
              }`}
            >
              <XCircle size={16} />
              {hasil.invalid} bermasalah
            </span>

            <label className="ml-auto inline-flex cursor-pointer items-center gap-2 text-gray-600">
              <input
                type="checkbox"
                checked={tampilSemua}
                onChange={(e) => setTampilSemua(e.target.checked)}
              />
              Tampilkan semua baris
            </label>
          </div>

          {semuaValid && (
            <div
              className="rounded-xl border border-green-200 bg-green-50 px-3 py-2 text-sm
                text-green-800"
            >
              <p className="font-medium">Semua baris lolos pemeriksaan.</p>
              <p className="mt-0.5">
                Per perusahaan: {ringkasan(hasil.per_perusahaan)}. Per jenis kontrak:{" "}
                {ringkasan(hasil.per_jenis_kontrak)}.
              </p>
            </div>
          )}

          {peringatan.length > 0 && (
            <div
              className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm
                text-amber-800"
            >
              <p className="inline-flex items-center gap-1.5 font-medium">
                <AlertTriangle size={15} />
                Peringatan (tidak menghalangi impor)
              </p>
              <ul className="mt-1 list-disc pl-5">
                {peringatan.map(([teks, n]) => (
                  <li key={teks}>
                    {teks} ({n} karyawan)
                  </li>
                ))}
              </ul>
            </div>
          )}

          {baris.length > 0 ? (
            <div className="max-h-96 overflow-auto rounded-xl border border-gray-200">
              <table className="w-full text-left text-sm">
                <thead className="sticky top-0 bg-gray-50 text-xs text-gray-500 uppercase">
                  <tr>
                    <th className="px-3 py-2">Baris</th>
                    <th className="px-3 py-2">Nomor Induk</th>
                    <th className="px-3 py-2">Nama</th>
                    <th className="px-3 py-2">Perusahaan</th>
                    <th className="px-3 py-2">Hasil</th>
                  </tr>
                </thead>
                <tbody>
                  {baris.map((r) => (
                    <tr
                      key={r.baris}
                      className={`border-t border-gray-100 align-top ${
                        r.valid ? "" : "bg-red-50/60"
                      }`}
                    >
                      <td className="px-3 py-2 text-gray-500">{r.baris}</td>
                      <td className="px-3 py-2">{r.nomor_induk ?? "-"}</td>
                      <td className="px-3 py-2">{r.nama_lengkap ?? "-"}</td>
                      <td className="px-3 py-2">{r.kd_perusahaan ?? "-"}</td>
                      <td className="px-3 py-2">
                        {r.valid ? (
                          <span className="text-green-700">OK</span>
                        ) : (
                          <ul className="space-y-0.5 text-red-600">
                            {r.pesan.map((p, i) => (
                              <li key={`${i}-${p}`}>{p}</li>
                            ))}
                          </ul>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            !semuaValid && (
              <p className="text-sm text-gray-500">Tidak ada baris untuk ditampilkan.</p>
            )
          )}

          {!semuaValid && (
            <p className="text-sm text-red-600">
              Perbaiki baris yang bermasalah di file Excel (nomor baris sama dengan nomor baris di
              Excel), simpan, lalu pilih file lagi. Impor hanya bisa dilakukan jika semua baris
              valid.
            </p>
          )}

          <div className="flex justify-end gap-3">
            <button
              onClick={reset}
              disabled={menyimpan}
              className="rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium
                text-gray-700 transition hover:bg-gray-100 disabled:opacity-50"
            >
              Batal
            </button>
            <button
              onClick={handleSimpan}
              disabled={!semuaValid || menyimpan}
              className="inline-flex items-center gap-2 rounded-xl bg-[#16a34a] px-4 py-2 text-sm
                font-medium text-white transition hover:bg-[#15803d] disabled:cursor-not-allowed
                disabled:opacity-50"
            >
              {menyimpan && <LoaderCircle size={16} className="animate-spin" />}
              {menyimpan ? "Mengimpor..." : `Impor ${hasil.total} Karyawan`}
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
