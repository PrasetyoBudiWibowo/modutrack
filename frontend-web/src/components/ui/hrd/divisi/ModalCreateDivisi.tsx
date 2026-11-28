"use client";

import { useMemo, useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import {
  createDivisi,
  type Divisi,
  type DivisiInput,
  type DivisiInputErrors,
  type OpsiPerusahaan,
} from "@/service/hrd/divisiService";
import { flattenTree, labelPohon } from "@/src/lib/divisiTree";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  induk: Divisi | null; // terisi jika dibuat lewat tombol + di sebuah divisi
  kdPerusahaan: string; // perusahaan yang sedang difilter, boleh kosong
  perusahaanOptions: OpsiPerusahaan[];
  semua: Divisi[];
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalCreateDivisi({
  induk,
  kdPerusahaan,
  perusahaanOptions,
  semua,
  onClose,
  onSuccess,
}: Props) {
  const [input, setInput] = useState<DivisiInput>({
    kd_perusahaan: induk?.kd_perusahaan ?? kdPerusahaan,
    kd_induk: induk?.kd_divisi ?? "",
    kode: "",
    nama_divisi: "",
    keterangan: "",
  });
  const [errors, setErrors] = useState<DivisiInputErrors>({});
  const [loading, setLoading] = useState(false);

  const pilihanInduk = useMemo(
    () =>
      flattenTree(
        semua.filter(
          (d) =>
            d.kd_perusahaan === input.kd_perusahaan && d.status === "AKTIF",
        ),
      ),
    [semua, input.kd_perusahaan],
  );

  const handleChange = (field: keyof DivisiInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  const handleSave = async () => {
    const newErrors: DivisiInputErrors = {};

    if (!input.kd_perusahaan)
      newErrors.kd_perusahaan = "Perusahaan harus dipilih";
    if (!input.kode.trim()) newErrors.kode = "Kode divisi tidak boleh kosong";
    if (!input.nama_divisi.trim())
      newErrors.nama_divisi = "Nama divisi tidak boleh kosong";

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    try {
      setLoading(true);

      const result = await createDivisi(input);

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
        const mapped: DivisiInputErrors = {};
        for (const key in server) {
          mapped[key as keyof DivisiInput] = server[key][0];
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

  const inputClass = (field: keyof DivisiInput) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[field] ? "border-red-500" : "border-gray-300"
    }`;

  return (
    <ModalShell
      title={induk ? "Tambah Sub-divisi" : "Tambah Divisi"}
      subtitle={induk?.nama_divisi}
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
            id="divisi-perusahaan"
            options={perusahaanOptions.map((p) => ({
              value: p.kd_perusahaan,
              label: `${p.nama} [${p.kode_cabang}]`,
            }))}
            value={input.kd_perusahaan}
            onChange={(v) => {
              setInput((prev) => ({ ...prev, kd_perusahaan: v, kd_induk: "" }));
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
            Induk divisi
          </label>
          <SearchSelect
            id="divisi-induk"
            options={pilihanInduk.map((n) => ({
              value: n.item.kd_divisi,
              label: labelPohon(n),
            }))}
            value={input.kd_induk}
            onChange={(v) => handleChange("kd_induk", v)}
            disabled={!!induk || !input.kd_perusahaan}
            invalid={!!errors.kd_induk}
            placeholder="-- Tanpa induk (divisi tingkat atas) --"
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
              placeholder="Contoh: KEU"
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
              Nama Divisi <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.nama_divisi}
              maxLength={150}
              autoFocus
              onChange={(e) =>
                handleChange("nama_divisi", e.target.value.toUpperCase())
              }
              className={inputClass("nama_divisi")}
            />
            {errors.nama_divisi && (
              <p className="mt-1 text-xs text-red-500">{errors.nama_divisi}</p>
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
