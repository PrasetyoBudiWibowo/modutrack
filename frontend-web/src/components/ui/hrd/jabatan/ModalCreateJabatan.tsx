"use client";

import { useMemo, useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import PeringatanLevel from "@/src/components/ui/hrd/jabatan/PeringatanLevel";
import { useOpsiDepartemen } from "@/src/components/ui/hrd/jabatan/useOpsiDepartemen";
import {
  createJabatan,
  type Jabatan,
  type JabatanInput,
  type JabatanInputErrors,
  type OpsiLevel,
  type OpsiPerusahaan,
} from "@/service/hrd/jabatanService";
import { flattenTree, labelPohon, peringatanLevelAtasan } from "@/src/lib/jabatanTree";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  induk: Jabatan | null; // terisi jika dibuat lewat tombol + di sebuah jabatan
  kdPerusahaan: string; // perusahaan yang sedang difilter, boleh kosong
  perusahaanOptions: OpsiPerusahaan[];
  levelOptions: OpsiLevel[];
  semua: Jabatan[];
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalCreateJabatan({
  induk,
  kdPerusahaan,
  perusahaanOptions,
  levelOptions,
  semua,
  onClose,
  onSuccess,
}: Props) {
  const [input, setInput] = useState<JabatanInput>({
    kd_perusahaan: induk?.kd_perusahaan ?? kdPerusahaan,
    kd_level_jabatan: "",
    kd_induk: induk?.kd_jabatan ?? "",
    kd_divisi: induk?.kd_divisi ?? "",
    kd_departemen: induk?.kd_departemen ?? "",
    kode: "",
    nama_jabatan: "",
    keterangan: "",
  });
  const [errors, setErrors] = useState<JabatanInputErrors>({});
  const [loading, setLoading] = useState(false);

  const { divisi, departemen, memuat: memuatStruktur } = useOpsiDepartemen(input.kd_perusahaan);

  // Departemen yang dipilih menentukan divisinya; bila divisi dipilih, daftar departemen dipersempit
  const departemenTampil = useMemo(
    () =>
      input.kd_divisi ? departemen.filter((d) => d.kd_divisi === input.kd_divisi) : departemen,
    [departemen, input.kd_divisi],
  );

  const gantiDivisi = (kdDivisi: string) => {
    setInput((prev) => {
      const dept = departemen.find((d) => d.kd_departemen === prev.kd_departemen);
      const cocok = !kdDivisi || (dept && dept.kd_divisi === kdDivisi);

      return {
        ...prev,
        kd_divisi: kdDivisi,
        kd_departemen: cocok ? prev.kd_departemen : "",
      };
    });
    setErrors((prev) => ({ ...prev, kd_divisi: "", kd_departemen: "" }));
  };

  const gantiDepartemen = (kdDept: string) => {
    setInput((prev) => {
      const dept = departemen.find((d) => d.kd_departemen === kdDept);

      return {
        ...prev,
        kd_departemen: kdDept,
        kd_divisi: dept?.kd_divisi ?? prev.kd_divisi,
      };
    });
    setErrors((prev) => ({ ...prev, kd_divisi: "", kd_departemen: "" }));
  };

  const pilihanInduk = useMemo(
    () =>
      flattenTree(
        semua.filter((d) => d.kd_perusahaan === input.kd_perusahaan && d.status === "AKTIF"),
      ),
    [semua, input.kd_perusahaan],
  );

  const peringatan = useMemo(() => {
    const level = levelOptions.find((l) => l.kd_level_jabatan === input.kd_level_jabatan);
    const atasan = semua.find((d) => d.kd_jabatan === input.kd_induk);

    if (!level || !atasan) return [];

    const pesan = peringatanLevelAtasan(
      { nama: level.nama, urutan: level.urutan },
      { nama: atasan.nama_level, urutan: atasan.urutan_level },
    );

    return pesan ? [pesan] : [];
  }, [levelOptions, semua, input.kd_level_jabatan, input.kd_induk]);

  const handleChange = (field: keyof JabatanInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  const inputClass = (field: keyof JabatanInput) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[field] ? "border-red-500" : "border-gray-300"
    }`;

  const handleSave = async () => {
    const newErrors: JabatanInputErrors = {};

    if (!input.kd_perusahaan) newErrors.kd_perusahaan = "Perusahaan harus dipilih";
    if (!input.kd_level_jabatan) newErrors.kd_level_jabatan = "Level jabatan harus dipilih";
    if (!input.kode.trim()) newErrors.kode = "Kode jabatan tidak boleh kosong";
    if (!input.nama_jabatan.trim()) newErrors.nama_jabatan = "Nama jabatan tidak boleh kosong";

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    try {
      setLoading(true);

      const result = await createJabatan(input);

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
    } catch (error) {
      if (
        axios.isAxiosError(error) &&
        error.response?.status === 422 &&
        error.response.data?.errors
      ) {
        const server = error.response.data.errors as Record<string, string[]>;
        const mapped: JabatanInputErrors = {};
        for (const key in server) {
          mapped[key as keyof JabatanInput] = server[key][0];
        }
        setErrors(mapped);
      } else {
        Swal.fire({
          icon: "error",
          title: "Gagal",
          text: getErrorMessage(error),
        });
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <ModalShell
      title="Tambah Jabatan"
      subtitle={induk ? `Bawahan dari ${induk.nama_jabatan}` : undefined}
      maxWidth="max-w-xl"
      onClose={onClose}
      footer={
        <>
          <button
            onClick={onClose}
            disabled={loading}
            className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700
              transition hover:bg-gray-100 disabled:opacity-50"
          >
            Batal
          </button>
          <button
            onClick={handleSave}
            disabled={loading}
            className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm
              font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed
              disabled:opacity-50"
          >
            {loading && <LoaderCircle size={16} className="animate-spin" />}
            {loading ? "Menyimpan..." : "Simpan"}
          </button>
        </>
      }
    >
      <div className="space-y-4">
        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Perusahaan <span className="text-red-500">*</span>
          </label>
          <SearchSelect
            id="jabatan-perusahaan"
            options={perusahaanOptions.map((p) => ({
              value: p.kd_perusahaan,
              label: `${p.nama} [${p.kode_cabang}]`,
            }))}
            value={input.kd_perusahaan}
            onChange={(v) => {
              setInput((prev) => ({
                ...prev,
                kd_perusahaan: v,
                kd_induk: "",
                kd_divisi: "",
                kd_departemen: "",
              }));
              setErrors((prev) => ({ ...prev, kd_perusahaan: "" }));
            }}
            disabled={!!induk}
            invalid={!!errors.kd_perusahaan}
            placeholder="-- Pilih perusahaan --"
          />
          {errors.kd_perusahaan && (
            <p className="mt-1 text-xs text-red-500">{errors.kd_perusahaan}</p>
          )}
          <p className="mt-1 text-xs text-gray-400">
            Perusahaan tidak dapat diganti setelah jabatan dibuat.
          </p>
        </div>

        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">Divisi</label>
            <SearchSelect
              id="jabatan-divisi"
              options={divisi.map((d) => ({
                value: d.kd_divisi,
                label: d.nama_divisi,
              }))}
              value={input.kd_divisi}
              onChange={gantiDivisi}
              disabled={!input.kd_perusahaan || memuatStruktur}
              invalid={!!errors.kd_divisi}
              placeholder={memuatStruktur ? "Memuat..." : "-- Semua divisi --"}
            />
            {errors.kd_divisi && <p className="mt-1 text-xs text-red-500">{errors.kd_divisi}</p>}
          </div>

          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">Departemen</label>
            <SearchSelect
              id="jabatan-departemen"
              options={departemenTampil.map((d) => ({
                value: d.kd_departemen,
                label:
                  !input.kd_divisi && d.nama_divisi
                    ? `${d.nama_departemen} (${d.nama_divisi})`
                    : d.nama_departemen,
              }))}
              value={input.kd_departemen}
              onChange={gantiDepartemen}
              disabled={!input.kd_perusahaan || memuatStruktur}
              invalid={!!errors.kd_departemen}
              placeholder={memuatStruktur ? "Memuat..." : "-- Semua departemen --"}
            />
            {errors.kd_departemen && (
              <p className="mt-1 text-xs text-red-500">{errors.kd_departemen}</p>
            )}
          </div>

          <p className="text-xs text-gray-400 md:col-span-2">
            Dikosongkan = jabatan umum. Diisi divisi saja = hanya untuk divisi itu. Diisi departemen
            = hanya untuk departemen itu (divisinya otomatis).
          </p>
        </div>

        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Kode <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.kode}
              maxLength={30}
              placeholder="Contoh: MGR-PRD"
              onChange={(e) => handleChange("kode", e.target.value.toUpperCase())}
              className={inputClass("kode")}
            />
            {errors.kode && <p className="mt-1 text-xs text-red-500">{errors.kode}</p>}
          </div>

          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Nama Jabatan <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.nama_jabatan}
              maxLength={150}
              autoFocus
              onChange={(e) => handleChange("nama_jabatan", e.target.value.toUpperCase())}
              className={inputClass("nama_jabatan")}
            />
            {errors.nama_jabatan && (
              <p className="mt-1 text-xs text-red-500">{errors.nama_jabatan}</p>
            )}
          </div>
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Level <span className="text-red-500">*</span>
          </label>
          <SearchSelect
            id="jabatan-level"
            options={levelOptions.map((l) => ({
              value: l.kd_level_jabatan,
              label: `${l.urutan}. ${l.nama} [${l.kode}]`,
            }))}
            value={input.kd_level_jabatan}
            onChange={(v) => handleChange("kd_level_jabatan", v)}
            invalid={!!errors.kd_level_jabatan}
            placeholder="-- Pilih level --"
          />
          {errors.kd_level_jabatan && (
            <p className="mt-1 text-xs text-red-500">{errors.kd_level_jabatan}</p>
          )}
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">Atasan langsung</label>
          <SearchSelect
            id="jabatan-induk"
            options={pilihanInduk.map((n) => ({
              value: n.item.kd_jabatan,
              label: labelPohon(n),
            }))}
            value={input.kd_induk}
            onChange={(v) => handleChange("kd_induk", v)}
            disabled={!!induk || !input.kd_perusahaan}
            invalid={!!errors.kd_induk}
            placeholder="-- Tanpa atasan (jabatan tingkat atas) --"
          />
          {errors.kd_induk && <p className="mt-1 text-xs text-red-500">{errors.kd_induk}</p>}
        </div>

        <PeringatanLevel pesan={peringatan} />

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">Keterangan</label>
          <input
            type="text"
            value={input.keterangan}
            maxLength={500}
            onChange={(e) => handleChange("keterangan", e.target.value.toUpperCase())}
            className={inputClass("keterangan")}
          />
          {errors.keterangan && <p className="mt-1 text-xs text-red-500">{errors.keterangan}</p>}
        </div>
      </div>
    </ModalShell>
  );
}
