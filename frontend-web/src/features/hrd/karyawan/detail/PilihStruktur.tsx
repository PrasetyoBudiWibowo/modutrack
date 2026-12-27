"use client";

import { useOpsiStruktur } from "../draft/useOpsiKontrak";
import { inputCls, labelCls } from "./komponenKontrak";

export type PilihanStruktur = { kdDivisi: string; kdDepartemen: string; kdJabatan: string };

type JabatanOpsi = {
  kd_jabatan: string;
  nama_jabatan: string;
  kd_departemen: string | null;
  kd_divisi: string | null;
};

// Jabatan milik departemen atau divisi hanya boleh dipakai di sana; jabatan umum bebas
const jabatanCocok = (j: JabatanOpsi, kdDept: string, kdDiv: string): boolean => {
  if (j.kd_departemen) {
    if (kdDept) return j.kd_departemen === kdDept;
    if (kdDiv) return j.kd_divisi === kdDiv;

    return true;
  }

  if (j.kd_divisi) return kdDiv ? j.kd_divisi === kdDiv : !kdDept;

  return true;
};

type Props = {
  kdPerusahaan: string;
  nilai: PilihanStruktur;
  onUbah: (nilai: PilihanStruktur) => void;
  disabled?: boolean;
};

export default function PilihStruktur({ kdPerusahaan, nilai, onUbah, disabled }: Props) {
  const { struktur, memuat, galat } = useOpsiStruktur(kdPerusahaan);

  const jabatanSaatIni = struktur?.jabatan.find((j) => j.kd_jabatan === nilai.kdJabatan);

  const ubahDivisi = (v: string) => {
    const dep = struktur?.departemen.find((d) => d.kd_departemen === nilai.kdDepartemen);
    const lepasDept = !!dep && !!v && dep.kd_divisi !== v;
    const kdDept = lepasDept ? "" : nilai.kdDepartemen;

    onUbah({
      kdDivisi: v,
      kdDepartemen: kdDept,
      kdJabatan: jabatanSaatIni && !jabatanCocok(jabatanSaatIni, kdDept, v) ? "" : nilai.kdJabatan,
    });
  };

  const ubahDepartemen = (v: string) => {
    const dep = struktur?.departemen.find((d) => d.kd_departemen === v);
    const kdDiv = dep?.kd_divisi ?? nilai.kdDivisi;

    onUbah({
      kdDivisi: kdDiv,
      kdDepartemen: v,
      kdJabatan: jabatanSaatIni && !jabatanCocok(jabatanSaatIni, v, kdDiv) ? "" : nilai.kdJabatan,
    });
  };

  const ubahJabatan = (v: string) => {
    const j = struktur?.jabatan.find((x) => x.kd_jabatan === v);

    onUbah({
      kdDivisi: j?.kd_departemen || j?.kd_divisi ? (j.kd_divisi ?? nilai.kdDivisi) : nilai.kdDivisi,
      kdDepartemen: j?.kd_departemen ?? nilai.kdDepartemen,
      kdJabatan: v,
    });
  };

  const departemen = (struktur?.departemen ?? []).filter(
    (d) => !nilai.kdDivisi || d.kd_divisi === nilai.kdDivisi,
  );
  const jabatan = (struktur?.jabatan ?? []).filter((j) =>
    jabatanCocok(j, nilai.kdDepartemen, nilai.kdDivisi),
  );

  const tunggu = !kdPerusahaan ? "Pilih perusahaan dulu" : memuat ? "Memuat..." : null;
  const mati = disabled || !!tunggu || galat;

  return (
    <div className="space-y-3">
      {galat && (
        <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">
          Divisi, departemen, dan jabatan gagal dimuat. Tutup lalu buka lagi.
        </p>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Divisi (opsional)</label>
          <select
            value={nilai.kdDivisi}
            onChange={(e) => ubahDivisi(e.target.value)}
            disabled={mati}
            className={inputCls}
          >
            <option value="">{tunggu ?? "Tanpa divisi"}</option>
            {(struktur?.divisi ?? []).map((d) => (
              <option key={d.kd_divisi} value={d.kd_divisi}>
                {d.nama_divisi}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className={labelCls}>Departemen (opsional)</label>
          <select
            value={nilai.kdDepartemen}
            onChange={(e) => ubahDepartemen(e.target.value)}
            disabled={mati}
            className={inputCls}
          >
            <option value="">{tunggu ?? "Tanpa departemen"}</option>
            {departemen.map((d) => (
              <option key={d.kd_departemen} value={d.kd_departemen}>
                {d.nama_departemen}
              </option>
            ))}
          </select>
        </div>
      </div>

      <div>
        <label className={labelCls}>Jabatan</label>
        <select
          value={nilai.kdJabatan}
          onChange={(e) => ubahJabatan(e.target.value)}
          disabled={mati}
          className={inputCls}
        >
          <option value="">{tunggu ?? "Pilih jabatan"}</option>
          {jabatan.map((j) => (
            <option key={j.kd_jabatan} value={j.kd_jabatan}>
              {j.nama_jabatan}
            </option>
          ))}
        </select>
        <p className="mt-1 text-xs text-gray-400">
          Jabatan milik sebuah departemen mengisi departemen dan divisinya otomatis.
        </p>
      </div>
    </div>
  );
}
