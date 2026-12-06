"use client";

import { useMemo } from "react";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import type { Jabatan, OpsiPerusahaan } from "@/service/hrd/jabatanService";
import type { CakupanExportJabatan } from "@/service/export/exportJabatanService";
import type { OpsiExportJabatan, PilihanBentuk } from "./opsiExportJabatan";

interface Props {
  semua: Jabatan[];
  deskripsiTampilan: string;
  perusahaan: OpsiPerusahaan[];
  opsi: OpsiExportJabatan;
  pilihanBentuk: PilihanBentuk[]; // teks bentuk file berbeda untuk Excel dan PDF
  onChange: (perubahan: Partial<OpsiExportJabatan>) => void;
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

const kartu = (aktif: boolean) =>
  `flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition ${
    aktif ? "border-blue-400 bg-blue-50" : "border-gray-200 hover:bg-gray-50"
  }`;

// Isian pilihan export (data yang diexport, isi file, bentuk file).
// Tidak tahu apakah hasilnya Excel atau PDF; itu urusan jendela yang memakainya.
export default function PilihanExportJabatan({
  semua,
  deskripsiTampilan,
  perusahaan,
  opsi,
  pilihanBentuk,
  onChange,
}: Props) {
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

  const togglePerusahaan = (kd: string) =>
    onChange({
      kdPerusahaan: opsi.kdPerusahaan.includes(kd)
        ? opsi.kdPerusahaan.filter((x) => x !== kd)
        : [...opsi.kdPerusahaan, kd],
    });

  return (
    <div className="space-y-5">
      <section>
        <h3 className="mb-2 text-sm font-semibold text-gray-800">
          1. Data yang diexport
        </h3>
        <div className="grid grid-cols-1 gap-2 md:grid-cols-2">
          {PILIHAN_CAKUPAN.map((p) => (
            <label key={p.nilai} className={kartu(opsi.cakupan === p.nilai)}>
              <input
                type="radio"
                name="cakupan-export"
                checked={opsi.cakupan === p.nilai}
                onChange={() => onChange({ cakupan: p.nilai })}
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

        {opsi.cakupan === "tampilan" && (
          <p className="mt-2 text-xs text-gray-500">
            Filter aktif: {deskripsiTampilan || "tidak ada filter"}
          </p>
        )}

        {opsi.cakupan === "perusahaan" && (
          <div className="mt-3 rounded-xl border border-gray-200 p-3">
            <div className="mb-2 flex items-center justify-between text-xs">
              <span className="text-gray-500">
                {opsi.kdPerusahaan.length} perusahaan dipilih
              </span>
              <span className="space-x-3">
                <button
                  type="button"
                  onClick={() =>
                    onChange({
                      kdPerusahaan: daftarPerusahaan.map(
                        (p) => p.kd_perusahaan,
                      ),
                    })
                  }
                  className="text-blue-600 hover:underline">
                  Pilih semua
                </button>
                <button
                  type="button"
                  onClick={() => onChange({ kdPerusahaan: [] })}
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
                    checked={opsi.kdPerusahaan.includes(p.kd_perusahaan)}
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

        {opsi.cakupan === "cabang" && (
          <div className="mt-3 space-y-2">
            <SearchSelect
              id="export-jabatan-akar"
              options={opsiJabatan}
              value={opsi.kdAkar}
              onChange={(v) => onChange({ kdAkar: v })}
              placeholder="-- Pilih jabatan --"
            />
            <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                checked={opsi.sertakanAkar}
                onChange={(e) => onChange({ sertakanAkar: e.target.checked })}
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
              checked={opsi.sertakanNonaktif}
              onChange={(e) => onChange({ sertakanNonaktif: e.target.checked })}
              className="h-4 w-4"
            />
            Sertakan jabatan nonaktif (ditulis abu-abu)
          </label>
          <label className="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
            <input
              type="checkbox"
              checked={opsi.kolomTambahan}
              onChange={(e) => onChange({ kolomTambahan: e.target.checked })}
              className="h-4 w-4"
            />
            Sertakan kolom tambahan (level, atasan, jumlah bawahan, status)
          </label>
        </div>
      </section>

      <section>
        <h3 className="mb-2 text-sm font-semibold text-gray-800">
          3. Bentuk file
        </h3>
        <div className="grid grid-cols-1 gap-2 md:grid-cols-3">
          {pilihanBentuk.map((p) => (
            <label key={p.nilai} className={kartu(opsi.bentuk === p.nilai)}>
              <input
                type="radio"
                name="bentuk-export"
                checked={opsi.bentuk === p.nilai}
                onChange={() => onChange({ bentuk: p.nilai })}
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
  );
}
