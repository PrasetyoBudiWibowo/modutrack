"use client";

import { useMemo, useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import {
  createDepartemen,
  type Departemen,
  type DepartemenInput,
  type DepartemenInputErrors,
  type OpsiDivisi,
  type OpsiPerusahaan,
} from "@/service/hrd/departemenService";
import { flattenTree, labelPohon } from "@/src/lib/departemenTree";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  induk: Departemen | null; // terisi jika dibuat lewat tombol + di sebuah departemen
  kdPerusahaan: string; // perusahaan awal, boleh kosong
  kdDivisi: string; // divisi awal, boleh kosong
  perusahaanOptions: OpsiPerusahaan[];
  divisiOptions: OpsiDivisi[];
  semua: Departemen[];
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalCreateDepartemen({
  induk,
  kdPerusahaan,
  kdDivisi,
  perusahaanOptions,
  divisiOptions,
  semua,
  onClose,
  onSuccess,
}: Props) {
  const [input, setInput] = useState<DepartemenInput>({
    kd_perusahaan: induk?.kd_perusahaan ?? kdPerusahaan,
    kd_divisi: induk ? (induk.kd_divisi ?? "") : kdDivisi,
    kd_induk: induk?.kd_departemen ?? "",
    kode: "",
    nama_departemen: "",
    keterangan: "",
  });
  const [errors, setErrors] = useState<DepartemenInputErrors>({});
  const [loading, setLoading] = useState(false);

  const pilihanDivisi = useMemo(
    () =>
      divisiOptions
        .filter(
          (d) =>
            d.kd_perusahaan === input.kd_perusahaan && d.status === "AKTIF",
        )
        .sort((a, b) => a.nama_divisi.localeCompare(b.nama_divisi)),
    [divisiOptions, input.kd_perusahaan],
  );

  const pilihanInduk = useMemo(
    () =>
      flattenTree(
        semua.filter(
          (d) =>
            d.kd_perusahaan === input.kd_perusahaan &&
            d.status === "AKTIF" &&
            (!input.kd_divisi || d.kd_divisi === input.kd_divisi),
        ),
      ),
    [semua, input.kd_perusahaan, input.kd_divisi],
  );

  const handleChange = (field: keyof DepartemenInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  // Sub-departemen otomatis mengikuti divisi induknya
  const handleChangeInduk = (kdIndukBaru: string) => {
    const indukDipilih = semua.find((d) => d.kd_departemen === kdIndukBaru);

    setInput((prev) => ({
      ...prev,
      kd_induk: kdIndukBaru,
      kd_divisi: indukDipilih ? (indukDipilih.kd_divisi ?? "") : prev.kd_divisi,
    }));
    setErrors((prev) => ({ ...prev, kd_induk: "", kd_divisi: "" }));
  };

  const handleSave = async () => {
    const newErrors: DepartemenInputErrors = {};

    if (!input.kd_perusahaan)
      newErrors.kd_perusahaan = "Perusahaan harus dipilih";
    if (!input.kode.trim())
      newErrors.kode = "Kode departemen tidak boleh kosong";
    if (!input.nama_departemen.trim())
      newErrors.nama_departemen = "Nama departemen tidak boleh kosong";

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    try {
      setLoading(true);

      const result = await createDepartemen(input);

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
        const mapped: DepartemenInputErrors = {};
        for (const key in server) {
          mapped[key as keyof DepartemenInput] = server[key][0];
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

  const inputClass = (field: keyof DepartemenInput) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[field] ? "border-red-500" : "border-gray-300"
    }`;

  const divisiTerkunci = !!induk || !!input.kd_induk;

  return (
    <ModalShell
      title={induk ? "Tambah Sub-departemen" : "Tambah Departemen"}
      subtitle={induk?.nama_departemen}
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
            {loading ? "Menyimpan..." : "Simpan"}
          </button>
        </>
      }>
      <div className="space-y-4">
        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Perusahaan <span className="text-red-500">*</span>
          </label>
          <SearchSelect
            id="departemen-perusahaan"
            options={perusahaanOptions.map((p) => ({
              value: p.kd_perusahaan,
              label: `${p.nama} [${p.kode_cabang}]`,
            }))}
            value={input.kd_perusahaan}
            onChange={(v) => {
              setInput((prev) => ({
                ...prev,
                kd_perusahaan: v,
                kd_divisi: "",
                kd_induk: "",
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
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Divisi
          </label>
          <SearchSelect
            id="departemen-divisi"
            options={pilihanDivisi.map((d) => ({
              value: d.kd_divisi,
              label: `${d.nama_divisi} [${d.kode}]`,
            }))}
            value={input.kd_divisi}
            onChange={(v) => {
              setInput((prev) => ({ ...prev, kd_divisi: v, kd_induk: "" }));
              setErrors((prev) => ({ ...prev, kd_divisi: "", kd_induk: "" }));
            }}
            disabled={divisiTerkunci || !input.kd_perusahaan}
            invalid={!!errors.kd_divisi}
            placeholder="-- Tanpa divisi --"
          />
          {divisiTerkunci ? (
            <p className="mt-1 text-xs text-gray-500">
              Sub-departemen otomatis mengikuti divisi induknya.
            </p>
          ) : (
            errors.kd_divisi && (
              <p className="mt-1 text-xs text-red-500">{errors.kd_divisi}</p>
            )
          )}
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Induk departemen
          </label>
          <SearchSelect
            id="departemen-induk"
            options={pilihanInduk.map((n) => ({
              value: n.item.kd_departemen,
              label: labelPohon(n),
            }))}
            value={input.kd_induk}
            onChange={handleChangeInduk}
            disabled={!!induk || !input.kd_perusahaan}
            invalid={!!errors.kd_induk}
            placeholder="-- Tanpa induk (departemen tingkat atas) --"
          />
          {errors.kd_induk && (
            <p className="mt-1 text-xs text-red-500">{errors.kd_induk}</p>
          )}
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
              placeholder="Contoh: PRD"
              onChange={(e) =>
                handleChange("kode", e.target.value.toUpperCase())
              }
              className={inputClass("kode")}
            />
            {errors.kode && (
              <p className="mt-1 text-xs text-red-500">{errors.kode}</p>
            )}
          </div>

          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Nama Departemen <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.nama_departemen}
              maxLength={150}
              autoFocus
              onChange={(e) =>
                handleChange("nama_departemen", e.target.value.toUpperCase())
              }
              className={inputClass("nama_departemen")}
            />
            {errors.nama_departemen && (
              <p className="mt-1 text-xs text-red-500">
                {errors.nama_departemen}
              </p>
            )}
          </div>
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Keterangan
          </label>
          <input
            type="text"
            value={input.keterangan}
            maxLength={500}
            onChange={(e) =>
              handleChange("keterangan", e.target.value.toUpperCase())
            }
            className={inputClass("keterangan")}
          />
          {errors.keterangan && (
            <p className="mt-1 text-xs text-red-500">{errors.keterangan}</p>
          )}
        </div>
      </div>
    </ModalShell>
  );
}
