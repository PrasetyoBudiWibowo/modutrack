"use client";

import { useMemo, useState } from "react";
import { Download, LoaderCircle } from "lucide-react";
import axios from "axios";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import type { Jabatan, OpsiPerusahaan } from "@/service/hrd/jabatanService";
import {
  downloadExcelJabatan,
  downloadPdfJabatan,
  type BentukExportJabatan,
  type CakupanExportJabatan,
} from "@/service/export/exportJabatanService";
import { descendantIds } from "@/src/lib/jabatanTree";
import { simpanBlob } from "@/src/lib/downloadFile";
import { todayLocal } from "@/src/lib/format";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  semua: Jabatan[];
  tampil: Jabatan[];
  deskripsiTampilan: string;
  jenis: "excel" | "pdf";
  perusahaan: OpsiPerusahaan[];
  onClose: () => void;
}

const PILIHAN_CAKUPAN: {
  nilai: CakupanExportJabatan;
  judul: string;
  info: string;
}[] = [
  {
    nilai: "tampilan",
    judul: "Sesuai tampilan sekarang",
    info: "Hanya jabatan yang tampil di layar, mengikuti filter dan pencarian.",
  },
  {
    nilai: "semua",
    judul: "Semua jabatan",
    info: "Seluruh jabatan dari semua perusahaan.",
  },
  {
    nilai: "perusahaan",
    judul: "Per perusahaan",
    info: "Pilih satu atau beberapa perusahaan.",
  },
  {
    nilai: "cabang",
    judul: "Satu jabatan beserta bawahannya",
    info: "Pilih satu jabatan, semua bawahannya ikut diexport.",
  },
];

const buatPilihanBentuk = (
  jenis: "excel" | "pdf",
): {
  nilai: BentukExportJabatan;
  judul: string;
  info: string;
}[] => [
  {
    nilai: "datar",
    judul: "Daftar datar",
    info:
      jenis === "pdf"
        ? "Satu tabel untuk semua perusahaan, nomor berlanjut."
        : "Satu sheet. Kolom awal sama dengan template import.",
  },
  {
    nilai: "per-perusahaan",
    judul:
      jenis === "pdf" ? "Tabel per perusahaan" : "Satu sheet per perusahaan",
    info:
      jenis === "pdf"
        ? "Tiap perusahaan punya tabel sendiri beserta jumlahnya."
        : "Tiap perusahaan di sheet sendiri, diberi nama kode cabang.",
  },
  {
    nilai: "pohon",
    judul: "Susunan pohon",
    info: "Nama jabatan menjorok sesuai tingkatnya, ada kolom Tingkat.",
  },
];

export default function ModalExportJabatan({
  jenis,
  semua,
  tampil,
  deskripsiTampilan,
  perusahaan,
  onClose,
}: Props) {
  const [cakupan, setCakupan] = useState<CakupanExportJabatan>("tampilan");
  const [kdPerusahaan, setKdPerusahaan] = useState<string[]>([]);
  const [kdAkar, setKdAkar] = useState("");
  const [sertakanAkar, setSertakanAkar] = useState(true);
  const [sertakanNonaktif, setSertakanNonaktif] = useState(true);
  const [kolomTambahan, setKolomTambahan] = useState(true);
  const [bentuk, setBentuk] = useState<BentukExportJabatan>("datar");
  const [loading, setLoading] = useState(false);

  const jumlahPerPerusahaan = useMemo(() => {
    const peta = new Map<string, number>();

    for (const d of semua) {
      peta.set(d.kd_perusahaan, (peta.get(d.kd_perusahaan) ?? 0) + 1);
    }

    return peta;
  }, [semua]);

  const daftarPerusahaan = useMemo(
    () => perusahaan.filter((p) => jumlahPerPerusahaan.has(p.kd_perusahaan)),
    [perusahaan, jumlahPerPerusahaan],
  );

  const opsiJabatan = useMemo(
    () =>
      [...semua]
        .sort(
          (a, b) =>
            (a.nama_perusahaan ?? "").localeCompare(b.nama_perusahaan ?? "") ||
            a.nama_jabatan.localeCompare(b.nama_jabatan),
        )
        .map((d) => ({
          value: d.kd_jabatan,
          label: `${d.nama_jabatan} [${d.kode}] · ${d.kode_cabang ?? "-"}`,
        })),
    [semua],
  );

  // Perkiraan jumlah baris untuk footer; file sebenarnya dibuat server
  const jumlahBaris = useMemo(() => {
    let baris: Jabatan[] = [];

    if (cakupan === "tampilan") {
      baris = tampil;
    } else if (cakupan === "semua") {
      baris = semua;
    } else if (cakupan === "perusahaan") {
      const dipilih = new Set(kdPerusahaan);
      baris = semua.filter((d) => dipilih.has(d.kd_perusahaan));
    } else if (kdAkar) {
      const ids = new Set(descendantIds(semua, kdAkar));
      if (sertakanAkar) ids.add(kdAkar);
      baris = semua.filter((d) => ids.has(d.kd_jabatan));
    }

    return sertakanNonaktif
      ? baris.length
      : baris.filter((d) => d.status === "AKTIF").length;
  }, [
    cakupan,
    tampil,
    semua,
    kdPerusahaan,
    kdAkar,
    sertakanAkar,
    sertakanNonaktif,
  ]);

  const togglePerusahaan = (kd: string) =>
    setKdPerusahaan((prev) =>
      prev.includes(kd) ? prev.filter((x) => x !== kd) : [...prev, kd],
    );

  const kurangPilihan =
    (cakupan === "perusahaan" && kdPerusahaan.length === 0) ||
    (cakupan === "cabang" && !kdAkar);

  const handleExport = async () => {
    const unduhFile =
      jenis === "pdf" ? downloadPdfJabatan : downloadExcelJabatan;
    try {
      setLoading(true);

      const blob = await downloadExcelJabatan({
        cakupan,
        kd_jabatan:
          cakupan === "tampilan" ? tampil.map((d) => d.kd_jabatan) : undefined,
        kd_perusahaan: cakupan === "perusahaan" ? kdPerusahaan : undefined,
        kd_jabatan_akar: cakupan === "cabang" ? kdAkar : undefined,
        sertakan_akar: sertakanAkar,
        tampil_nonaktif: sertakanNonaktif,
        kolom_tambahan: kolomTambahan,
        bentuk,
        label_filter: cakupan === "tampilan" ? deskripsiTampilan : undefined,
      });

      simpanBlob(
        blob,
        `jabatan-${cakupan}-${todayLocal()}.${jenis === "pdf" ? "pdf" : "xlsx"}`,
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

  const kartu = (aktif: boolean) =>
    `flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition ${
      aktif ? "border-blue-400 bg-blue-50" : "border-gray-200 hover:bg-gray-50"
    }`;

  return (
    <ModalShell
      title={`Export Jabatan ke ${jenis === "pdf" ? "PDF" : "Excel"}`}
      subtitle={
        jenis === "pdf"
          ? "Hasilnya berupa file PDF (landscape A4)"
          : "Hasilnya berupa file Excel (.xlsx)"
      }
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
            disabled={loading || kurangPilihan || jumlahBaris === 0}
            className="inline-flex items-center gap-2 rounded-lg bg-[#16a34a] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#15803d] disabled:cursor-not-allowed disabled:opacity-50">
            {loading ? (
              <LoaderCircle size={16} className="animate-spin" />
            ) : (
              <Download size={16} />
            )}
            {loading ? "Membuat file..." : "Export"}
          </button>
        </>
      }>
      <div className="space-y-5">
        <section>
          <h3 className="mb-2 text-sm font-semibold text-gray-800">
            1. Data yang diexport
          </h3>
          <div className="grid grid-cols-1 gap-2 md:grid-cols-2">
            {PILIHAN_CAKUPAN.map((p) => (
              <label key={p.nilai} className={kartu(cakupan === p.nilai)}>
                <input
                  type="radio"
                  name="cakupan-export"
                  checked={cakupan === p.nilai}
                  onChange={() => setCakupan(p.nilai)}
                  className="mt-1"
                />
                <span>
                  <span className="block text-sm font-medium text-gray-800">
                    {p.judul}
                  </span>
                  <span className="block text-xs text-gray-500">{p.info}</span>
                </span>
              </label>
            ))}
          </div>

          {cakupan === "tampilan" && (
            <p className="mt-2 text-xs text-gray-500">
              Filter aktif: {deskripsiTampilan || "tidak ada filter"}
            </p>
          )}

          {cakupan === "perusahaan" && (
            <div className="mt-3 rounded-xl border border-gray-200 p-3">
              <div className="mb-2 flex items-center justify-between text-xs">
                <span className="text-gray-500">
                  {kdPerusahaan.length} perusahaan dipilih
                </span>
                <span className="space-x-3">
                  <button
                    type="button"
                    onClick={() =>
                      setKdPerusahaan(
                        daftarPerusahaan.map((p) => p.kd_perusahaan),
                      )
                    }
                    className="text-blue-600 hover:underline">
                    Pilih semua
                  </button>
                  <button
                    type="button"
                    onClick={() => setKdPerusahaan([])}
                    className="text-gray-500 hover:underline">
                    Kosongkan
                  </button>
                </span>
              </div>
              <div className="grid max-h-48 grid-cols-1 gap-1 overflow-y-auto md:grid-cols-2">
                {daftarPerusahaan.map((p) => (
                  <label
                    key={p.kd_perusahaan}
                    className="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-gray-50">
                    <input
                      type="checkbox"
                      checked={kdPerusahaan.includes(p.kd_perusahaan)}
                      onChange={() => togglePerusahaan(p.kd_perusahaan)}
                      className="h-4 w-4"
                    />
                    <span className="flex-1">
                      {p.nama}{" "}
                      <span className="font-mono text-xs text-gray-500">
                        {p.kode_cabang}
                      </span>
                    </span>
                    <span className="text-xs text-gray-400">
                      {jumlahPerPerusahaan.get(p.kd_perusahaan)}
                    </span>
                  </label>
                ))}
              </div>
            </div>
          )}

          {cakupan === "cabang" && (
            <div className="mt-3 space-y-2">
              <SearchSelect
                id="export-jabatan-akar"
                options={opsiJabatan}
                value={kdAkar}
                onChange={setKdAkar}
                placeholder="-- Pilih jabatan --"
              />
              <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                <input
                  type="checkbox"
                  checked={sertakanAkar}
                  onChange={(e) => setSertakanAkar(e.target.checked)}
                  className="h-4 w-4"
                />
                Sertakan jabatan yang dipilih itu sendiri
              </label>
            </div>
          )}
        </section>

        <section>
          <h3 className="mb-2 text-sm font-semibold text-gray-800">
            2. Isi file
          </h3>
          <div className="space-y-2">
            <label className="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                checked={sertakanNonaktif}
                onChange={(e) => setSertakanNonaktif(e.target.checked)}
                className="h-4 w-4"
              />
              Sertakan jabatan nonaktif (ditulis abu-abu)
            </label>
            <label className="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                checked={kolomTambahan}
                onChange={(e) => setKolomTambahan(e.target.checked)}
                className="h-4 w-4"
              />
              Sertakan kolom tambahan (nama level, atasan, jumlah bawahan,
              status)
            </label>
          </div>
        </section>

        <section>
          <h3 className="mb-2 text-sm font-semibold text-gray-800">
            3. Bentuk file
          </h3>
          <div className="grid grid-cols-1 gap-2 md:grid-cols-3">
            {buatPilihanBentuk(jenis).map((p) => (
              <label key={p.nilai} className={kartu(bentuk === p.nilai)}>
                <input
                  type="radio"
                  name="bentuk-export"
                  checked={bentuk === p.nilai}
                  onChange={() => setBentuk(p.nilai)}
                  className="mt-1"
                />
                <span>
                  <span className="block text-sm font-medium text-gray-800">
                    {p.judul}
                  </span>
                  <span className="block text-xs text-gray-500">{p.info}</span>
                </span>
              </label>
            ))}
          </div>
        </section>
      </div>
    </ModalShell>
  );
}
