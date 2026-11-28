"use client";

import { useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import {
  updateDivisi,
  type Divisi,
  type DivisiUpdateInput,
} from "@/service/hrd/divisiService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";

interface Props {
  item: Divisi;
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalEditDivisi({ item, onClose, onSuccess }: Props) {
  const [input, setInput] = useState<DivisiUpdateInput>({
    kode: item.kode,
    nama_divisi: item.nama_divisi,
    keterangan: item.keterangan ?? "",
    tgl_berlaku: todayLocal(),
    alasan: "",
  });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [loading, setLoading] = useState(false);

  const handleChange = (field: keyof DivisiUpdateInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  const handleSave = async () => {
    const newErrors: Record<string, string> = {};

    if (!input.kode.trim()) newErrors.kode = "Kode divisi tidak boleh kosong";
    if (!input.nama_divisi.trim())
      newErrors.nama_divisi = "Nama divisi tidak boleh kosong";

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    try {
      setLoading(true);

      const result = await updateDivisi(item.kd_divisi, input);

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
        const mapped: Record<string, string> = {};
        for (const key in server) mapped[key] = server[key][0];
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

  const inputClass = (field: string) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[field] ? "border-red-500" : "border-gray-300"
    }`;

  return (
    <ModalShell
      title="Ubah Divisi"
      subtitle={item.nama_divisi}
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
            {loading ? "Menyimpan..." : "Simpan Perubahan"}
          </button>
        </>
      }>
      <div className="space-y-4">
        <p className="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
          Perusahaan:{" "}
          <span className="font-medium text-gray-800">
            {item.nama_perusahaan ?? "-"}
          </span>
          . Perusahaan pemilik divisi tidak dapat diganti. Perubahan nama atau
          kode berlaku untuk semua data yang memakai divisi ini.
        </p>

        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Kode <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.kode}
              maxLength={30}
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

        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Berlaku mulai
            </label>
            <input
              type="date"
              value={input.tgl_berlaku}
              onChange={(e) => handleChange("tgl_berlaku", e.target.value)}
              className={inputClass("tgl_berlaku")}
            />
          </div>

          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Alasan
            </label>
            <input
              type="text"
              value={input.alasan}
              maxLength={500}
              onChange={(e) => handleChange("alasan", e.target.value)}
              className={inputClass("alasan")}
            />
          </div>
        </div>
      </div>
    </ModalShell>
  );
}
