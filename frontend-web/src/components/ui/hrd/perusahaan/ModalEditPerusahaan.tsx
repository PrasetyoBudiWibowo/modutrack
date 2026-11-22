"use client";

import { useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import {
  ChoiceButton,
  FormSection,
} from "@/src/components/ui/common/FormParts";
import { useWilayahOpsi } from "@/src/components/ui/hrd/perusahaan/useWilayahOpsi";
import {
  updatePerusahaan,
  type OpsiTipe,
  type Perusahaan,
  type PerusahaanInput,
} from "@/service/hrd/perusahaanService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";
import SearchSelect, {
  toOptions,
} from "@/src/components/ui/common/SearchSelect";

interface Props {
  item: Perusahaan;
  tipeOptions: OpsiTipe[];
  onClose: () => void;
  onSuccess: () => void;
}

const dariItem = (p: Perusahaan): PerusahaanInput => ({
  kode_cabang: p.kode_cabang,
  nama: p.nama,
  singkatan: p.singkatan ?? "",
  kd_tipe_perusahaan: p.kd_tipe_perusahaan,
  kd_induk: p.kd_induk ?? "",
  badan_hukum_sendiri: p.badan_hukum_sendiri,
  nama_badan_hukum: p.nama_badan_hukum ?? "",
  npwp: p.npwp ?? "",
  no_akta: p.no_akta ?? "",
  kd_provinsi: p.kd_provinsi ?? "",
  kd_kabupaten_kota: p.kd_kabupaten_kota ?? "",
  kd_kecamatan: p.kd_kecamatan ?? "",
  mode_desa: p.mode_desa ?? "",
  kd_village: p.kd_village ?? "",
  nama_desa_manual: p.nama_desa_manual ?? "",
  alamat_rinci: p.alamat_rinci ?? "",
  kode_pos: p.kode_pos ?? "",
  telepon: p.telepon ?? "",
  email: p.email ?? "",
  tgl_berdiri: p.tgl_berdiri ?? "",
  nib: p.nib ?? "",
  kbli: p.kbli ?? "",
  no_sk_kemenkumham: p.no_sk_kemenkumham ?? "",
  status_pkp: p.status_pkp ?? "",
  nitku: p.nitku ?? "",
  kode_bpjs_tk: p.kode_bpjs_tk ?? "",
  kode_bpjs_kesehatan: p.kode_bpjs_kesehatan ?? "",
  zona_waktu: p.zona_waktu ?? "WIB",
  website: p.website ?? "",
  nama_penanggung_jawab: p.nama_penanggung_jawab ?? "",
  jabatan_penanggung_jawab: p.jabatan_penanggung_jawab ?? "",
});

export default function ModalEditPerusahaan({
  item,
  tipeOptions,
  onClose,
  onSuccess,
}: Props) {
  const isAkar = item.kd_induk === null;

  const [input, setInput] = useState<PerusahaanInput>(() => dariItem(item));
  const [tglBerlaku, setTglBerlaku] = useState(todayLocal());
  const [alasan, setAlasan] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [loading, setLoading] = useState(false);

  const { opsi, setOpsi, muat } = useWilayahOpsi(input);

  const clearError = (key: string) => setErrors((p) => ({ ...p, [key]: "" }));

  const set = (name: keyof PerusahaanInput, value: string) => {
    setInput((p) => ({
      ...p,
      [name]: name === "kode_cabang" ? value.toUpperCase() : value,
    }));
    clearError(name);
  };

  /* ---- alamat berjenjang ---- */
  const pilihProvinsi = (v: string) => {
    setInput((p) => ({
      ...p,
      kd_provinsi: v,
      kd_kabupaten_kota: "",
      kd_kecamatan: "",
      mode_desa: "",
      kd_village: "",
      nama_desa_manual: "",
    }));
    setOpsi((p) => ({ ...p, kota: v ? null : [], kecamatan: [], desa: [] }));
    if (v) muat("kota", v);
  };

  const pilihKota = (v: string) => {
    setInput((p) => ({
      ...p,
      kd_kabupaten_kota: v,
      kd_kecamatan: "",
      mode_desa: "",
      kd_village: "",
      nama_desa_manual: "",
    }));
    setOpsi((p) => ({ ...p, kecamatan: v ? null : [], desa: [] }));
    if (v) muat("kecamatan", v);
  };

  const pilihKecamatan = (v: string) => {
    setInput((p) => ({
      ...p,
      kd_kecamatan: v,
      mode_desa: v ? "PILIH" : "",
      kd_village: "",
      nama_desa_manual: "",
    }));
    setOpsi((p) => ({ ...p, desa: v ? null : [] }));
    if (v) muat("desa", v);
  };

  const pilihModeDesa = (m: "PILIH" | "MANUAL") => {
    setInput((p) => ({
      ...p,
      mode_desa: m,
      kd_village: "",
      nama_desa_manual: "",
    }));
    if (
      m === "PILIH" &&
      input.kd_kecamatan &&
      (opsi.desa === null || opsi.desa.length === 0)
    ) {
      setOpsi((p) => ({ ...p, desa: null }));
      muat("desa", input.kd_kecamatan);
    }
  };

  const kosongkanAlamat = () => {
    setInput((p) => ({
      ...p,
      kd_provinsi: "",
      kd_kabupaten_kota: "",
      kd_kecamatan: "",
      mode_desa: "",
      kd_village: "",
      nama_desa_manual: "",
      alamat_rinci: "",
      kode_pos: "",
    }));
    setOpsi((p) => ({ ...p, kota: [], kecamatan: [], desa: [] }));
  };

  /* ---- tipe dan badan hukum ---- */
  const tipePilihan = isAkar
    ? tipeOptions.filter((t) => t.boleh_badan_hukum === "YA")
    : tipeOptions;
  const tipeSaatIniTidakAda = !tipePilihan.some(
    (t) => t.kd_tipe_perusahaan === item.kd_tipe_perusahaan,
  );
  const tipeSel = tipeOptions.find(
    (t) => t.kd_tipe_perusahaan === input.kd_tipe_perusahaan,
  );
  const tipeMelarang = tipeSel?.boleh_badan_hukum === "TIDAK";
  const badanHukum = isAkar || input.badan_hukum_sendiri === "YA";

  const pilihTipe = (kd: string) => {
    const t = tipeOptions.find((x) => x.kd_tipe_perusahaan === kd);

    setInput((p) => ({
      ...p,
      kd_tipe_perusahaan: kd,
      badan_hukum_sendiri:
        !isAkar && t?.boleh_badan_hukum === "TIDAK"
          ? "TIDAK"
          : p.badan_hukum_sendiri,
    }));
    clearError("kd_tipe_perusahaan");
  };

  const validate = () => {
    const e: Record<string, string> = {};

    if (!input.kode_cabang.trim())
      e.kode_cabang = "Kode cabang tidak boleh kosong";
    else if (!/^[A-Za-z0-9-]+$/.test(input.kode_cabang)) {
      e.kode_cabang = "Kode cabang hanya boleh huruf, angka, dan tanda hubung";
    }

    if (!input.nama.trim()) e.nama = "Nama tidak boleh kosong";
    if (!input.kd_tipe_perusahaan) e.kd_tipe_perusahaan = "Tipe harus dipilih";

    if (badanHukum) {
      if (!input.nama_badan_hukum.trim())
        e.nama_badan_hukum = "Nama badan hukum wajib diisi";
      const digit = input.npwp.replace(/\D/g, "");
      if (digit.length !== 15 && digit.length !== 16)
        e.npwp = "NPWP harus 15 atau 16 digit";
    }

    const adaAlamat = [
      input.kd_provinsi,
      input.kd_kabupaten_kota,
      input.kd_kecamatan,
      input.mode_desa,
      input.kd_village,
      input.nama_desa_manual,
      input.alamat_rinci,
      input.kode_pos,
    ].some((v) => v.trim() !== "");

    if (adaAlamat) {
      if (!input.kd_provinsi) e.kd_provinsi = "Provinsi wajib dipilih";
      if (!input.kd_kabupaten_kota)
        e.kd_kabupaten_kota = "Kabupaten/kota wajib dipilih";
      if (!input.kd_kecamatan) e.kd_kecamatan = "Kecamatan wajib dipilih";
      if (
        input.kd_kecamatan &&
        input.mode_desa === "PILIH" &&
        !input.kd_village
      )
        e.kd_village = "Desa/kelurahan wajib dipilih";
      if (
        input.kd_kecamatan &&
        input.mode_desa === "MANUAL" &&
        !input.nama_desa_manual.trim()
      ) {
        e.nama_desa_manual = "Nama desa/kelurahan wajib diisi";
      }
    }

    if (input.kode_pos && !/^\d{5}$/.test(input.kode_pos))
      e.kode_pos = "Kode pos harus 5 digit";
    if (input.email && !/^\S+@\S+\.\S+$/.test(input.email))
      e.email = "Format email tidak valid";
    if (input.telepon && !/^[0-9+\-\s()]{6,30}$/.test(input.telepon))
      e.telepon = "Format telepon tidak valid";

    if (badanHukum) {
      if (input.nib && input.nib.replace(/\D/g, "").length !== 13)
        e.nib = "NIB harus 13 digit";
      if (input.kbli && !/^\d{5}$/.test(input.kbli))
        e.kbli = "KBLI harus 5 digit";
    }

    if (input.nitku && input.nitku.replace(/\D/g, "").length !== 22)
      e.nitku = "NITKU harus 22 digit";

    if (input.website && !/^https?:\/\/\S+\.\S+$/.test(input.website)) {
      e.website = "Awali dengan http:// atau https://";
    }

    setErrors(e);
    return Object.keys(e).length === 0;
  };

  const handleSave = async () => {
    if (!validate()) return;

    let konfirmasi = false;

    if (
      item.badan_hukum_sendiri === "YA" &&
      !isAkar &&
      input.badan_hukum_sendiri === "TIDAK"
    ) {
      const c = await Swal.fire({
        title: "Ubah menjadi ikut pusat?",
        text: "Nama badan hukum, NPWP, dan nomor akta unit ini akan dihapus.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Ya, lanjutkan",
        cancelButtonText: "Batal",
      });
      if (!c.isConfirmed) return;
      konfirmasi = true;
    }

    try {
      setLoading(true);

      const result = await updatePerusahaan(item.kd_perusahaan, {
        ...input,
        badan_hukum_sendiri: isAkar ? "YA" : input.badan_hukum_sendiri,
        tgl_berlaku: tglBerlaku,
        alasan,
        konfirmasi_hapus_legal: konfirmasi,
      });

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

  const inputClass = (key: string) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 disabled:bg-gray-50 disabled:text-gray-400 ${
      errors[key] ? "border-red-500" : "border-gray-300"
    }`;

  const err = (key: string) =>
    errors[key] && <p className="mt-1 text-xs text-red-500">{errors[key]}</p>;

  return (
    <ModalShell
      title="Ubah Data"
      subtitle={item.kd_perusahaan}
      maxWidth="max-w-2xl"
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
      <div className="space-y-7">
        {/* IDENTITAS */}
        <FormSection title="Identitas">
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Kode Cabang <span className="text-red-500">*</span>
              </label>
              <input
                type="text"
                value={input.kode_cabang}
                maxLength={30}
                autoFocus
                onChange={(e) =>
                  set("kode_cabang", e.target.value.toUpperCase())
                }
                className={inputClass("kode_cabang")}
              />
              {err("kode_cabang")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Singkatan
              </label>
              <input
                type="text"
                value={input.singkatan}
                maxLength={30}
                onChange={(e) => set("singkatan", e.target.value.toUpperCase())}
                className={inputClass("singkatan")}
              />
              {err("singkatan")}
            </div>

            <div className="md:col-span-2">
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Nama <span className="text-red-500">*</span>
              </label>
              <input
                type="text"
                value={input.nama}
                maxLength={150}
                onChange={(e) => set("nama", e.target.value.toUpperCase())}
                className={inputClass("nama")}
              />
              {err("nama")}
            </div>

            <div className="md:col-span-2">
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Tipe <span className="text-red-500">*</span>
              </label>
              <SearchSelect
                id="tipe"
                options={[
                  ...tipePilihan.map((t) => ({
                    value: t.kd_tipe_perusahaan,
                    label: t.nama,
                  })),
                  ...(tipeSaatIniTidakAda
                    ? [
                        {
                          value: item.kd_tipe_perusahaan,
                          label: item.nama_tipe ?? "-",
                        },
                      ]
                    : []),
                ]}
                value={input.kd_tipe_perusahaan}
                onChange={pilihTipe}
                invalid={!!errors.kd_tipe_perusahaan}
                placeholder="-- Pilih tipe --"
              />
              {err("kd_tipe_perusahaan")}
              <p className="mt-1 text-xs text-gray-400">
                Perubahan tipe tercatat di riwayat
              </p>
            </div>
          </div>
        </FormSection>

        {/* BADAN HUKUM */}
        <FormSection title="Badan hukum">
          {isAkar ? (
            <p className="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">
              Grup utama selalu berbadan hukum sendiri.
            </p>
          ) : (
            <div className="grid grid-cols-1 gap-2 md:grid-cols-2">
              <ChoiceButton
                title="Ikut pusat"
                desc="Memakai badan hukum induk terdekat"
                selected={input.badan_hukum_sendiri === "TIDAK"}
                onClick={() => set("badan_hukum_sendiri", "TIDAK")}
              />
              <ChoiceButton
                title="Badan hukum sendiri"
                desc={
                  tipeMelarang
                    ? "Tipe ini tidak boleh berbadan hukum"
                    : "Punya NPWP dan akta sendiri"
                }
                selected={input.badan_hukum_sendiri === "YA"}
                disabled={tipeMelarang}
                onClick={() => set("badan_hukum_sendiri", "YA")}
              />
            </div>
          )}

          {badanHukum && (
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div className="md:col-span-2">
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Nama Badan Hukum <span className="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  value={input.nama_badan_hukum}
                  maxLength={150}
                  onChange={(e) =>
                    set("nama_badan_hukum", e.target.value.toUpperCase())
                  }
                  className={inputClass("nama_badan_hukum")}
                />
                {err("nama_badan_hukum")}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  NPWP <span className="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  value={input.npwp}
                  maxLength={25}
                  inputMode="numeric"
                  placeholder="15 atau 16 digit"
                  onChange={(e) => set("npwp", e.target.value.toUpperCase())}
                  className={inputClass("npwp")}
                />
                {err("npwp")}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Nomor Akta
                </label>
                <input
                  type="text"
                  value={input.no_akta}
                  maxLength={60}
                  onChange={(e) => set("no_akta", e.target.value.toUpperCase())}
                  className={inputClass("no_akta")}
                />
                {err("no_akta")}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  NIB
                </label>
                <input
                  type="text"
                  value={input.nib}
                  maxLength={20}
                  inputMode="numeric"
                  placeholder="13 digit"
                  onChange={(e) => set("nib", e.target.value.toUpperCase())}
                  className={inputClass("nib")}
                />
                {err("nib")}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  KBLI (bidang usaha utama)
                </label>
                <input
                  type="text"
                  value={input.kbli}
                  maxLength={5}
                  inputMode="numeric"
                  placeholder="5 digit"
                  onChange={(e) =>
                    set("kbli", e.target.value.toUpperCase().replace(/\D/g, ""))
                  }
                  className={inputClass("kbli")}
                />
                {err("kbli")}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  No. SK Kemenkumham
                </label>
                <input
                  type="text"
                  value={input.no_sk_kemenkumham}
                  maxLength={60}
                  onChange={(e) =>
                    set("no_sk_kemenkumham", e.target.value.toUpperCase())
                  }
                  className={inputClass("no_sk_kemenkumham")}
                />
                {err("no_sk_kemenkumham")}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Status PKP
                </label>
                <SearchSelect
                  id="status-pkp"
                  options={[
                    { value: "YA", label: "Ya, Pengusaha Kena Pajak" },
                    { value: "TIDAK", label: "Bukan PKP" },
                  ]}
                  value={input.status_pkp}
                  onChange={(v) => set("status_pkp", v)}
                  placeholder="-- Belum diisi --"
                />
                {err("status_pkp")}
              </div>
            </div>
          )}
        </FormSection>

        <FormSection title="Penanggung jawab (opsional)">
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Nama
              </label>
              <input
                type="text"
                value={input.nama_penanggung_jawab}
                maxLength={150}
                placeholder="Direktur atau kepala cabang"
                onChange={(e) =>
                  set("nama_penanggung_jawab", e.target.value.toUpperCase())
                }
                className={inputClass("nama_penanggung_jawab")}
              />
              {err("nama_penanggung_jawab")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Jabatan
              </label>
              <input
                type="text"
                value={input.jabatan_penanggung_jawab}
                maxLength={100}
                onChange={(e) =>
                  set("jabatan_penanggung_jawab", e.target.value.toUpperCase())
                }
                className={inputClass("jabatan_penanggung_jawab")}
              />
              {err("jabatan_penanggung_jawab")}
            </div>
          </div>
        </FormSection>

        {/* PAJAK, BPJS, DAN OPERASIONAL */}
        <FormSection title="Pajak, BPJS, dan operasional (opsional)">
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                NITKU
              </label>
              <input
                type="text"
                value={input.nitku}
                maxLength={30}
                inputMode="numeric"
                placeholder="22 digit"
                onChange={(e) => set("nitku", e.target.value.toUpperCase())}
                className={inputClass("nitku")}
              />
              {err("nitku")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Zona Waktu
              </label>
              <SearchSelect
                id="zona-waktu"
                options={[
                  { value: "WIB", label: "WIB" },
                  { value: "WITA", label: "WITA" },
                  { value: "WIT", label: "WIT" },
                ]}
                value={input.zona_waktu}
                onChange={(v) => set("zona_waktu", v)}
                clearable={false}
              />
              {err("zona_waktu")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Kode BPJS Ketenagakerjaan
              </label>
              <input
                type="text"
                value={input.kode_bpjs_tk}
                maxLength={30}
                onChange={(e) =>
                  set("kode_bpjs_tk", e.target.value.toUpperCase())
                }
                className={inputClass("kode_bpjs_tk")}
              />
              {err("kode_bpjs_tk")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Kode BPJS Kesehatan
              </label>
              <input
                type="text"
                value={input.kode_bpjs_kesehatan}
                maxLength={30}
                onChange={(e) =>
                  set("kode_bpjs_kesehatan", e.target.value.toUpperCase())
                }
                className={inputClass("kode_bpjs_kesehatan")}
              />
              {err("kode_bpjs_kesehatan")}
            </div>

            <div className="md:col-span-2">
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Website
              </label>
              <input
                type="text"
                value={input.website}
                maxLength={150}
                placeholder="https://contoh.co.id"
                onChange={(e) => set("website", e.target.value)}
                className={inputClass("website")}
              />
              {err("website")}
            </div>
          </div>
        </FormSection>

        {/* ALAMAT */}
        <FormSection title="Alamat (opsional)">
          <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Provinsi
              </label>
              <SearchSelect
                id="provinsi"
                options={toOptions(opsi.provinsi)}
                value={input.kd_provinsi}
                onChange={pilihProvinsi}
                loading={opsi.provinsi === null}
                invalid={!!errors.kd_provinsi}
                placeholder="-- Pilih provinsi --"
              />
              {err("kd_provinsi")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Kabupaten / Kota
              </label>
              <SearchSelect
                id="kota"
                options={toOptions(opsi.kota)}
                value={input.kd_kabupaten_kota}
                onChange={pilihKota}
                disabled={!input.kd_provinsi}
                loading={opsi.kota === null}
                invalid={!!errors.kd_kabupaten_kota}
                placeholder="-- Pilih kabupaten/kota --"
              />
              {err("kd_kabupaten_kota")}
            </div>

            <div className="md:col-span-2">
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Kecamatan
              </label>
              <SearchSelect
                id="kecamatan"
                options={toOptions(opsi.kecamatan)}
                value={input.kd_kecamatan}
                onChange={pilihKecamatan}
                disabled={!input.kd_kabupaten_kota}
                loading={opsi.kecamatan === null}
                invalid={!!errors.kd_kecamatan}
                placeholder="-- Pilih kecamatan --"
              />
              {err("kd_kecamatan")}
            </div>
          </div>

          {input.kd_kecamatan && (
            <>
              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Desa / Kelurahan
                </label>
                <div className="grid grid-cols-1 gap-2 md:grid-cols-2">
                  <ChoiceButton
                    title="Pilih dari daftar"
                    desc="Mengambil dari data wilayah"
                    selected={input.mode_desa === "PILIH"}
                    onClick={() => pilihModeDesa("PILIH")}
                  />
                  <ChoiceButton
                    title="Tulis sendiri"
                    desc="Jika tidak ada di daftar"
                    selected={input.mode_desa === "MANUAL"}
                    onClick={() => pilihModeDesa("MANUAL")}
                  />
                </div>
              </div>

              {input.mode_desa === "PILIH" && (
                <div>
                  <SearchSelect
                    id="desa"
                    options={toOptions(opsi.desa)}
                    value={input.kd_village}
                    onChange={(v) => set("kd_village", v)}
                    loading={opsi.desa === null}
                    invalid={!!errors.kd_village}
                    placeholder="-- Pilih desa/kelurahan --"
                  />
                  {err("kd_village")}
                  {opsi.desa !== null && opsi.desa.length === 0 && (
                    <p className="mt-1 text-xs text-amber-700">
                      Data desa/kelurahan belum tersedia untuk kecamatan ini.
                      Pilih &quot;Tulis sendiri&quot;.
                    </p>
                  )}
                </div>
              )}

              {input.mode_desa === "MANUAL" && (
                <div>
                  <input
                    type="text"
                    value={input.nama_desa_manual}
                    maxLength={150}
                    placeholder="Nama desa/kelurahan"
                    onChange={(e) =>
                      set("nama_desa_manual", e.target.value.toUpperCase())
                    }
                    className={inputClass("nama_desa_manual")}
                  />
                  {err("nama_desa_manual")}
                </div>
              )}

              <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div className="md:col-span-2">
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Alamat Rinci
                  </label>
                  <input
                    type="text"
                    value={input.alamat_rinci}
                    maxLength={500}
                    placeholder="Jalan, nomor, RT/RW, gedung"
                    onChange={(e) =>
                      set("alamat_rinci", e.target.value.toUpperCase())
                    }
                    className={inputClass("alamat_rinci")}
                  />
                  {err("alamat_rinci")}
                </div>

                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Kode Pos
                  </label>
                  <input
                    type="text"
                    value={input.kode_pos}
                    maxLength={5}
                    inputMode="numeric"
                    onChange={(e) =>
                      set(
                        "kode_pos",
                        e.target.value.toUpperCase().replace(/\D/g, ""),
                      )
                    }
                    className={inputClass("kode_pos")}
                  />
                  {err("kode_pos")}
                </div>
              </div>
            </>
          )}

          {(input.kd_provinsi || input.alamat_rinci || input.kode_pos) && (
            <button
              type="button"
              onClick={kosongkanAlamat}
              className="text-xs font-medium text-red-600 transition hover:underline">
              Kosongkan alamat
            </button>
          )}
        </FormSection>

        {/* KONTAK DAN WAKTU */}
        <FormSection title="Kontak dan waktu (opsional)">
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Telepon
              </label>
              <input
                type="text"
                value={input.telepon}
                maxLength={30}
                onChange={(e) => set("telepon", e.target.value.toUpperCase())}
                className={inputClass("telepon")}
              />
              {err("telepon")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Email
              </label>
              <input
                type="email"
                value={input.email}
                maxLength={150}
                onChange={(e) => set("email", e.target.value)}
                className={inputClass("email")}
              />
              {err("email")}
            </div>

            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Tanggal Berdiri
              </label>
              <input
                type="date"
                value={input.tgl_berdiri}
                onChange={(e) => set("tgl_berdiri", e.target.value)}
                className={inputClass("tgl_berdiri")}
              />
              {err("tgl_berdiri")}
            </div>
          </div>
        </FormSection>

        {/* CATATAN PERUBAHAN */}
        <FormSection title="Catatan perubahan (opsional)">
          <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Berlaku mulai
              </label>
              <input
                type="date"
                value={tglBerlaku}
                onChange={(e) => setTglBerlaku(e.target.value)}
                className={inputClass("tgl_berlaku")}
              />
              {err("tgl_berlaku")}
            </div>

            <div className="md:col-span-2">
              <label className="mb-1 block text-sm font-medium text-gray-700">
                Alasan
              </label>
              <input
                type="text"
                value={alasan}
                maxLength={500}
                placeholder="Mis. sesuai SK nomor ..."
                onChange={(e) => setAlasan(e.target.value)}
                className={inputClass("alasan")}
              />
            </div>
          </div>
        </FormSection>
      </div>
    </ModalShell>
  );
}
