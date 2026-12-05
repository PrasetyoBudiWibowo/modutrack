"use client";

import { useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import {
  updateLevelJabatan,
  type LevelJabatan,
  type LevelJabatanInput,
  type LevelJabatanInputErrors,
} from "@/service/hrd/levelJabatanService";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  item: LevelJabatan;
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalEditLevelJabatan({
  item,
  onClose,
  onSuccess,
}: Props) {
  const [input, setInput] = useState<LevelJabatanInput>({
    kode: item.kode,
    nama: item.nama,
    urutan: String(item.urutan),
    keterangan: item.keterangan ?? "",
  });
  const [errors, setErrors] = useState<LevelJabatanInputErrors>({});
  const [loading, setLoading] = useState(false);

  const handleChange = (field: keyof LevelJabatanInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  const inputClass = (field: keyof LevelJabatanInput) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[field] ? "border-red-500" : "border-gray-300"
    }`;

  const handleSave = async () => {
    const newErrors: LevelJabatanInputErrors = {};

    if (!input.kode.trim()) newErrors.kode = "Kode level tidak boleh kosong";
    if (!input.nama.trim()) newErrors.nama = "Nama level tidak boleh kosong";

    const angka = Number(input.urutan);
    if (!input.urutan.trim()) {
      newErrors.urutan = "Urutan level tidak boleh kosong";
    } else if (!Number.isInteger(angka) || angka < 1 || angka > 99) {
      newErrors.urutan = "Urutan harus angka bulat 1 sampai 99";
    }

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    try {
      setLoading(true);

      const result = await updateLevelJabatan(item.kd_level_jabatan, input);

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
        const mapped: LevelJabatanInputErrors = {};
        for (const key in server) {
          mapped[key as keyof LevelJabatanInput] = server[key][0];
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
      title="Ubah Level Jabatan"
      subtitle={item.kd_level_jabatan}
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
      <div className="space-y-5">
        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Kode <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.kode}
              maxLength={30}
              placeholder="Contoh: MGR"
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
              Nama Level <span className="text-red-500">*</span>
            </label>
            <input
              type="text"
              value={input.nama}
              maxLength={100}
              autoFocus
              placeholder="Contoh: MANAJER"
              onChange={(e) =>
                handleChange("nama", e.target.value.toUpperCase())
              }
              className={inputClass("nama")}
            />
            {errors.nama && (
              <p className="mt-1 text-xs text-red-500">{errors.nama}</p>
            )}
          </div>
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Urutan <span className="text-red-500">*</span>
          </label>
          <input
            type="number"
            min={1}
            max={99}
            step={1}
            value={input.urutan}
            placeholder="1 sampai 99"
            onChange={(e) => handleChange("urutan", e.target.value)}
            className={inputClass("urutan")}
          />
          {errors.urutan && (
            <p className="mt-1 text-xs text-red-500">{errors.urutan}</p>
          )}
          <p className="mt-1 text-xs text-gray-400">
            Angka 1 adalah level tertinggi. Makin besar angkanya, makin rendah
            levelnya. Boleh ada beberapa level dengan urutan yang sama.
          </p>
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
