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
  updateJabatan,
  type Jabatan,
  type JabatanUpdateInput,
  type OpsiLevel,
} from "@/service/hrd/jabatanService";
import { peringatanLevelAtasan, peringatanLevelBawahan } from "@/src/lib/jabatanTree";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";

interface Props {
  item: Jabatan;
  levelOptions: OpsiLevel[];
  semua: Jabatan[];
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalEditJabatan({ item, levelOptions, semua, onClose, onSuccess }: Props) {
  const [input, setInput] = useState<JabatanUpdateInput>({
    kd_level_jabatan: item.kd_level_jabatan,
    kd_divisi: item.kd_divisi ?? "",
    kd_departemen: item.kd_departemen ?? "",
    kode: item.kode,
    nama_jabatan: item.nama_jabatan,
    keterangan: item.keterangan ?? "",
    tgl_berlaku: todayLocal(),
    alasan: "",
  });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [loading, setLoading] = useState(false);

  const { divisi, departemen, memuat: memuatStruktur } = useOpsiDepartemen(item.kd_perusahaan);

  const pilihanDivisi = useMemo(() => {
    const daftar = divisi.map((d) => ({
      value: d.kd_divisi,
      label: d.nama_divisi,
    }));

    if (item.kd_divisi && !memuatStruktur && !daftar.some((d) => d.value === item.kd_divisi)) {
      daftar.push({
        value: item.kd_divisi,
        label: `${item.nama_divisi ?? item.kd_divisi} (nonaktif)`,
      });
    }

    return daftar;
  }, [divisi, memuatStruktur, item]);

  const pilihanDepartemen = useMemo(() => {
    const daftar = departemen
      .filter((d) => !input.kd_divisi || d.kd_divisi === input.kd_divisi)
      .map((d) => ({
        value: d.kd_departemen,
        label:
          !input.kd_divisi && d.nama_divisi
            ? `${d.nama_departemen} (${d.nama_divisi})`
            : d.nama_departemen,
      }));

    if (
      item.kd_departemen &&
      !memuatStruktur &&
      !daftar.some((d) => d.value === item.kd_departemen) &&
      !departemen.some((d) => d.kd_departemen === item.kd_departemen)
    ) {
      daftar.push({
        value: item.kd_departemen,
        label: `${item.nama_departemen ?? item.kd_departemen} (nonaktif)`,
      });
    }

    return daftar;
  }, [departemen, memuatStruktur, item, input.kd_divisi]);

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

  // level lama tetap tampil di pilihan walau sudah nonaktif, supaya tidak terlihat kosong
  const pilihanLevel = useMemo(() => {
    const daftar = [...levelOptions];

    if (!daftar.some((l) => l.kd_level_jabatan === item.kd_level_jabatan)) {
      daftar.push({
        kd_level_jabatan: item.kd_level_jabatan,
        kode: item.kode_level ?? "-",
        nama: `${item.nama_level ?? "-"} (nonaktif)`,
        urutan: item.urutan_level ?? 0,
      });
    }

    return daftar.sort((a, b) => a.urutan - b.urutan);
  }, [levelOptions, item]);

  const peringatan = useMemo(() => {
    const level = pilihanLevel.find((l) => l.kd_level_jabatan === input.kd_level_jabatan);

    if (!level || level.kd_level_jabatan === item.kd_level_jabatan) return [];

    const info = { nama: level.nama, urutan: level.urutan };
    const atasan = semua.find((d) => d.kd_jabatan === item.kd_induk);
    const bawahan = semua.filter((d) => d.kd_induk === item.kd_jabatan);

    return [
      peringatanLevelAtasan(
        info,
        atasan ? { nama: atasan.nama_level, urutan: atasan.urutan_level } : null,
      ),
      peringatanLevelBawahan(info, bawahan),
    ].filter((p): p is string => p !== null);
  }, [pilihanLevel, semua, item, input.kd_level_jabatan]);

  const handleChange = (field: keyof JabatanUpdateInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  const handleSave = async () => {
    const newErrors: Record<string, string> = {};

    if (!input.kd_level_jabatan) newErrors.kd_level_jabatan = "Level jabatan harus dipilih";
    if (!input.kode.trim()) newErrors.kode = "Kode jabatan tidak boleh kosong";
    if (!input.nama_jabatan.trim()) newErrors.nama_jabatan = "Nama jabatan tidak boleh kosong";

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    try {
      setLoading(true);

      const result = await updateJabatan(item.kd_jabatan, input);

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
      title="Ubah Jabatan"
      subtitle={item.nama_jabatan}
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
            {loading ? "Menyimpan..." : "Simpan Perubahan"}
          </button>
        </>
      }
    >
      <div className="space-y-4">
        <p className="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
          Perusahaan:{" "}
          <span className="font-medium text-gray-800">{item.nama_perusahaan ?? "-"}</span>.
          Perusahaan pemilik jabatan tidak dapat diganti. Untuk mengubah atasan, pakai tombol Pindah
          Atasan.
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
            id="jabatan-level-ubah"
            options={pilihanLevel.map((l) => ({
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

        <PeringatanLevel pesan={peringatan} />

        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">Divisi</label>
            <SearchSelect
              id="jabatan-divisi-ubah"
              options={pilihanDivisi}
              value={input.kd_divisi}
              onChange={gantiDivisi}
              disabled={memuatStruktur}
              invalid={!!errors.kd_divisi}
              placeholder={memuatStruktur ? "Memuat..." : "-- Semua divisi --"}
            />
            {errors.kd_divisi && <p className="mt-1 text-xs text-red-500">{errors.kd_divisi}</p>}
          </div>

          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">Departemen</label>
            <SearchSelect
              id="jabatan-departemen-ubah"
              options={pilihanDepartemen}
              value={input.kd_departemen}
              onChange={gantiDepartemen}
              disabled={memuatStruktur}
              invalid={!!errors.kd_departemen}
              placeholder={memuatStruktur ? "Memuat..." : "-- Semua departemen --"}
            />
            {errors.kd_departemen && (
              <p className="mt-1 text-xs text-red-500">{errors.kd_departemen}</p>
            )}
          </div>

          <p className="text-xs text-gray-400 md:col-span-2">
            Dikosongkan = jabatan umum. Karyawan yang sudah ditempatkan tidak ikut berubah.
          </p>
        </div>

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

        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">Berlaku mulai</label>
            <input
              type="date"
              value={input.tgl_berlaku}
              onChange={(e) => handleChange("tgl_berlaku", e.target.value)}
              className={inputClass("tgl_berlaku")}
            />
          </div>

          <div className="md:col-span-2">
            <label className="mb-1 block text-sm font-medium text-gray-700">Alasan</label>
            <input
              type="text"
              value={input.alasan}
              maxLength={500}
              onChange={(e) => handleChange("alasan", e.target.value.toUpperCase())}
              className={inputClass("alasan")}
            />
            {errors.alasan && <p className="mt-1 text-xs text-red-500">{errors.alasan}</p>}
          </div>
        </div>
      </div>
    </ModalShell>
  );
}
