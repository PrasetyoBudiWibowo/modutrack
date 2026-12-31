"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { Eye, EyeOff, FileText, LoaderCircle, Trash2 } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import { ChoiceButton } from "@/src/components/ui/common/FormParts";
import ChecklistAturanPassword from "@/src/components/ui/user/ChecklistAturanPassword";
import TampilPasswordSementara from "@/src/components/ui/user/TampilPasswordSementara";
import type { UserLevel } from "@/service/user/userManagementService";
import {
  buatPermintaan,
  getOpsiPermintaan,
  type BasisPermintaan,
  type OpsiPermintaan,
  type PermintaanInput,
  type PermintaanInputErrors,
  type PermintaanTerkirim,
} from "@/service/user/userPermintaanService";
import {
  createUserBaru,
  getKaryawanTersedia,
  getLevelAkun,
  type AsalAkun,
  type KaryawanTersedia,
  type UserBaruHasil,
  type UserBaruInput,
  type UserBaruInputErrors,
} from "@/service/user/userBaruService";
import { semuaAturanPasswordTerpenuhi } from "@/src/lib/aturanPassword";
import { useKebijakanPassword } from "@/src/hooks/useKebijakanPassword";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  onClose: () => void;
  onSuccess: () => void;
  /** Super admin memakai user-management (bawaan), HRD memakai akun */
  basis?: BasisPermintaan;
}

type ModePassword = "ACAK" | "MANUAL";

const MAKS_BUKTI = 2 * 1024 * 1024;

// Email disembunyikan dulu (belum dipakai). Ubah ke true untuk menampilkannya lagi.
const TAMPILKAN_EMAIL = false;

const initialInput: UserBaruInput = {
  asal_akun: "KARYAWAN",
  kd_karyawan: "",
  user_name: "",
  level_user_id: "",
  email: "",
  password: "",
};

const permintaanAwal: PermintaanInput = {
  user_name: "",
  level_user_id: "",
  kd_perusahaan: "",
  kd_karyawan_penanggung_jawab: "",
  alasan: "",
  masa_berlaku_hari: "90",
};

const teksUkuran = (byte: number) =>
  byte >= 1024 * 1024
    ? `${(byte / 1024 / 1024).toFixed(1)} MB`
    : `${Math.max(1, Math.round(byte / 1024))} KB`;

export default function ModalCreateUser({ onClose, onSuccess, basis = "user-management" }: Props) {
  const kebijakan = useKebijakanPassword();
  const [input, setInput] = useState<UserBaruInput>(initialInput);
  const [bukti, setBukti] = useState<File | null>(null);
  const [modePassword, setModePassword] = useState<ModePassword>("ACAK");
  const [showPassword, setShowPassword] = useState(false);
  const [levels, setLevels] = useState<UserLevel[]>([]);
  const [karyawan, setKaryawan] = useState<KaryawanTersedia[] | null>(null);
  const [errors, setErrors] = useState<UserBaruInputErrors>({});
  const [loading, setLoading] = useState(false);
  const [hasil, setHasil] = useState<UserBaruHasil | null>(null);

  // Akun tanpa karyawan: dikirim sebagai permintaan yang menunggu persetujuan
  const [minta, setMinta] = useState<PermintaanInput>(permintaanAwal);
  const [errMinta, setErrMinta] = useState<PermintaanInputErrors>({});
  const [opsi, setOpsi] = useState<OpsiPermintaan | null>(null);
  const [terkirim, setTerkirim] = useState<PermintaanTerkirim | null>(null);

  const fileInput = useRef<HTMLInputElement>(null);

  useEffect(() => {
    let active = true;
    getLevelAkun(basis)
      .then((res) => active && setLevels(res.data ?? []))
      .catch(console.error);

    getKaryawanTersedia(basis);

    getOpsiPermintaan(basis)
      .then((res) => active && setOpsi(res.data ?? { perusahaan: [], karyawan: [] }))
      .catch((error) => {
        console.error(error);
        if (active) setOpsi({ perusahaan: [], karyawan: [] });
      });

    return () => {
      active = false;
    };
  }, [basis]);

  const levelOptions = useMemo(
    () => levels.map((l) => ({ value: String(l.id), label: l.level_user })),
    [levels],
  );

  const karyawanOptions = useMemo(
    () =>
      (karyawan ?? []).map((k) => ({
        value: k.kd_karyawan,
        label: `${k.nama_lengkap} (${k.nomor_induk})`,
      })),
    [karyawan],
  );

  const dariKaryawan = input.asal_akun === "KARYAWAN";

  const perusahaanOptions = useMemo(
    () => (opsi?.perusahaan ?? []).map((p) => ({ value: p.kd_perusahaan, label: p.nama })),
    [opsi],
  );

  const penanggungJawabOptions = useMemo(
    () =>
      (opsi?.karyawan ?? []).map((k) => ({
        value: k.kd_karyawan,
        label: `${k.nama_lengkap} (${k.nomor_induk})`,
      })),
    [opsi],
  );

  const ubahMinta = (field: keyof PermintaanInput, value: string) => {
    setMinta((prev) => ({ ...prev, [field]: value }));
    setErrMinta((prev) => ({ ...prev, [field]: "" }));
  };

  const clearError = (field: keyof UserBaruInputErrors) =>
    setErrors((prev) => ({ ...prev, [field]: "" }));

  const handleChange = (field: keyof UserBaruInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    clearError(field);
  };

  const pilihAsal = (asal: AsalAkun) => {
    if (asal === input.asal_akun) return;

    setInput((prev) => ({
      ...prev,
      asal_akun: asal,
      kd_karyawan: "",
      user_name: "",
    }));
    setErrors({});
    setErrMinta({});
    setBukti(null);
  };

  const pilihKaryawan = (kd: string) => {
    const k = karyawan?.find((x) => x.kd_karyawan === kd);

    setInput((prev) => ({
      ...prev,
      kd_karyawan: kd,
      user_name: k ? k.saran_user_name : prev.user_name,
    }));
    setErrors((prev) => ({ ...prev, kd_karyawan: "", user_name: "" }));
  };

  const handleFile = (e: React.ChangeEvent<HTMLInputElement>) => {
    const dipilih = e.target.files?.[0];
    e.target.value = "";
    if (!dipilih) return;

    const pdf = dipilih.type === "application/pdf" || dipilih.name.toLowerCase().endsWith(".pdf");

    if (!pdf) {
      setErrMinta((p) => ({ ...p, bukti: "Berkas bukti harus berformat PDF" }));
      return;
    }

    if (dipilih.size > MAKS_BUKTI) {
      setErrMinta((p) => ({ ...p, bukti: "Ukuran berkas bukti maksimal 2 MB" }));
      return;
    }

    setBukti(dipilih);
    setErrMinta((p) => ({ ...p, bukti: "" }));
  };

  const validate = () => {
    const e: UserBaruInputErrors = {};

    if (!input.kd_karyawan) e.kd_karyawan = "Karyawan harus dipilih";

    if (!input.user_name.trim()) {
      e.user_name = "User name tidak boleh kosong";
    } else if (!/^[A-Z\s]+$/.test(input.user_name)) {
      e.user_name = "User name hanya boleh huruf dan spasi";
    }

    if (!input.level_user_id) e.level_user_id = "Level user harus dipilih";

    if (input.email && !/^\S+@\S+\.\S+$/.test(input.email)) {
      e.email = "Format email tidak valid";
    }

    if (
      modePassword === "MANUAL" &&
      !semuaAturanPasswordTerpenuhi(input.password, input.user_name, kebijakan)
    ) {
      e.password = "Password belum memenuhi semua aturan";
    }

    setErrors(e);
    return Object.keys(e).length === 0;
  };

  const validasiPermintaan = () => {
    const e: PermintaanInputErrors = {};
    const hari = Number(minta.masa_berlaku_hari);

    if (!minta.user_name.trim()) {
      e.user_name = "User name tidak boleh kosong";
    } else if (!/^[A-Z\s]+$/.test(minta.user_name)) {
      e.user_name = "User name hanya boleh huruf dan spasi";
    }

    if (!minta.level_user_id) e.level_user_id = "Level user harus dipilih";
    if (!minta.kd_perusahaan) e.kd_perusahaan = "Perusahaan harus dipilih";
    if (!minta.kd_karyawan_penanggung_jawab)
      e.kd_karyawan_penanggung_jawab = "Penanggung jawab harus dipilih";

    if (minta.alasan.trim().length < 10) e.alasan = "Alasan minimal 10 karakter";

    if (!Number.isInteger(hari) || hari < 1 || hari > 365) {
      e.masa_berlaku_hari = "Masa berlaku harus antara 1 dan 365 hari";
    }

    if (!bukti) e.bukti = "Berkas bukti (PDF) wajib diunggah";

    setErrMinta(e);
    return Object.keys(e).length === 0;
  };

  const kirimPermintaan = async () => {
    if (!validasiPermintaan() || !bukti) return;

    try {
      setLoading(true);

      const result = await buatPermintaan(
        { ...minta, user_name: minta.user_name.trim(), alasan: minta.alasan.trim() },
        bukti,
        basis,
      );

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      setTerkirim(result.data as PermintaanTerkirim);
    } catch (error) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(error) });
    } finally {
      setLoading(false);
    }
  };

  const handleSave = async () => {
    if (!dariKaryawan) {
      await kirimPermintaan();
      return;
    }

    if (!validate()) return;

    try {
      setLoading(true);

      const result = await createUserBaru(
        {
          ...input,
          user_name: input.user_name.trim(),
          password: modePassword === "MANUAL" ? input.password : "",
        },
        bukti,
        basis,
      );

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      setHasil(result.data as UserBaruHasil);
    } catch (error) {
      if (
        axios.isAxiosError(error) &&
        error.response?.status === 422 &&
        error.response.data?.errors
      ) {
        const server = error.response.data.errors as Record<string, string[]>;
        const mapped: UserBaruInputErrors = {};
        for (const key in server) {
          mapped[key as keyof UserBaruInputErrors] = server[key][0];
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

  // Daftar dimuat ulang hanya setelah jendela hasil ditutup
  const handleTutup = () => {
    if (hasil || terkirim) onSuccess();
    onClose();
  };

  const inputClass = (key: keyof UserBaruInputErrors) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[key] ? "border-red-500" : "border-gray-300"
    }`;

  const kelasMinta = (key: keyof PermintaanInputErrors) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errMinta[key] ? "border-red-500" : "border-gray-300"
    }`;

  return (
    <ModalShell
      title="Tambah User"
      maxWidth="max-w-3xl"
      subtitle={
        hasil
          ? "User berhasil dibuat"
          : terkirim
            ? "Permintaan terkirim"
            : dariKaryawan
              ? "Buat akun user baru"
              : "Ajukan akun tanpa karyawan"
      }
      onClose={handleTutup}
      footer={
        hasil || terkirim ? (
          <button
            onClick={handleTutup}
            className="rounded-lg bg-[#3b82f6] px-4 py-2 text-sm font-medium text-white transition
              hover:bg-[#2563eb]"
          >
            Selesai
          </button>
        ) : (
          <>
            <button
              onClick={handleTutup}
              disabled={loading}
              className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium
                text-gray-700 transition hover:bg-gray-100 disabled:opacity-50"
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
              {loading ? "Menyimpan..." : dariKaryawan ? "Buat User" : "Kirim Permintaan"}
            </button>
          </>
        )
      }
    >
      {terkirim ? (
        <div className="space-y-3">
          <div className="rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800">
            Permintaan <b>{terkirim.kd_permintaan}</b> untuk akun <b>{terkirim.user_name}</b>{" "}
            terkirim.
          </div>
          <p className="text-sm text-gray-600">
            Akun belum bisa dipakai login. Akun aktif setelah <b>super admin lain</b> (bukan pembuat
            permintaan) menyetujuinya. Sandi sementara dibuat saat disetujui dan ditampilkan kepada
            penyetuju.
          </p>
        </div>
      ) : hasil ? (
        <TampilPasswordSementara
          userName={hasil.user_name}
          passwordSementara={hasil.password_sementara}
          wajibGanti={hasil.wajib_ganti_password}
        />
      ) : (
        <div className="space-y-5">
          <div>
            <label className="mb-2 block text-sm font-medium text-gray-700">
              Sumber akun <span className="text-red-500">*</span>
            </label>
            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
              <ChoiceButton
                title="Ambil dari karyawan"
                desc="Akun dihubungkan ke data karyawan dan langsung aktif"
                selected={dariKaryawan}
                onClick={() => pilihAsal("KARYAWAN")}
              />
              <ChoiceButton
                title="Bukan dari karyawan"
                desc="Diajukan dengan alasan dan bukti, aktif setelah disetujui super admin lain"
                selected={!dariKaryawan}
                onClick={() => pilihAsal("MANUAL")}
              />
            </div>
          </div>

          {dariKaryawan ? (
            <>
              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Karyawan <span className="text-red-500">*</span>
                </label>
                <SearchSelect
                  id="create-user-karyawan"
                  options={karyawanOptions}
                  value={input.kd_karyawan}
                  onChange={pilihKaryawan}
                  invalid={!!errors.kd_karyawan}
                  loading={karyawan === null}
                  placeholder="-- Cari nama atau nomor induk --"
                />
                <p className="mt-1 text-xs text-gray-400">
                  Hanya karyawan aktif yang belum punya akun. Akun otomatis dinonaktifkan saat
                  karyawan keluar.
                </p>
                {karyawan !== null && karyawan.length === 0 && (
                  <p className="mt-1 text-xs text-amber-600">
                    Tidak ada karyawan yang belum memiliki akun.
                  </p>
                )}
                {errors.kd_karyawan && (
                  <p className="mt-1 text-xs text-red-500">{errors.kd_karyawan}</p>
                )}
              </div>

              <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    User Name <span className="text-red-500">*</span>
                  </label>
                  <input
                    type="text"
                    value={input.user_name}
                    maxLength={100}
                    autoComplete="off"
                    placeholder="Contoh: SITI AMINAH"
                    onChange={(e) => handleChange("user_name", e.target.value.toUpperCase())}
                    className={inputClass("user_name")}
                  />
                  <p className="mt-1 text-xs text-gray-400">
                    Hanya huruf dan spasi. Dipakai user untuk login. Terisi dari nama karyawan,
                    boleh diubah.
                  </p>
                  {errors.user_name && (
                    <p className="mt-1 text-xs text-red-500">{errors.user_name}</p>
                  )}
                </div>

                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Level User <span className="text-red-500">*</span>
                  </label>
                  <SearchSelect
                    id="create-user-level"
                    options={levelOptions}
                    value={input.level_user_id}
                    onChange={(v) => handleChange("level_user_id", v)}
                    invalid={!!errors.level_user_id}
                    loading={levels.length === 0}
                    placeholder="-- Pilih level --"
                  />
                  {errors.level_user_id && (
                    <p className="mt-1 text-xs text-red-500">{errors.level_user_id}</p>
                  )}
                </div>
              </div>

              {TAMPILKAN_EMAIL && (
                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Email <span className="text-xs font-normal text-gray-400">(opsional)</span>
                  </label>
                  <input
                    type="email"
                    value={input.email}
                    maxLength={150}
                    autoComplete="off"
                    onChange={(e) => handleChange("email", e.target.value)}
                    className={inputClass("email")}
                  />
                  {errors.email && <p className="mt-1 text-xs text-red-500">{errors.email}</p>}
                </div>
              )}

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Berkas bukti <span className="text-xs font-normal text-gray-400">(opsional)</span>
                </label>

                <input
                  ref={fileInput}
                  type="file"
                  accept="application/pdf,.pdf"
                  onChange={handleFile}
                  className="hidden"
                />

                {bukti ? (
                  <div
                    className="flex items-center justify-between gap-3 rounded-lg border
                      border-gray-300 px-3 py-2"
                  >
                    <div className="flex min-w-0 items-center gap-2">
                      <FileText size={18} className="flex-shrink-0 text-red-500" />
                      <span className="truncate text-sm text-gray-700">{bukti.name}</span>
                      <span className="flex-shrink-0 text-xs text-gray-400">
                        {teksUkuran(bukti.size)}
                      </span>
                    </div>
                    <button
                      type="button"
                      onClick={() => setBukti(null)}
                      title="Buang berkas"
                      className="rounded-lg p-1.5 text-red-500 transition hover:bg-red-50"
                    >
                      <Trash2 size={16} />
                    </button>
                  </div>
                ) : (
                  <button
                    type="button"
                    onClick={() => fileInput.current?.click()}
                    className={`flex w-full items-center justify-center gap-2 rounded-lg border
                      border-dashed px-3 py-2 text-sm text-gray-600 transition hover:bg-gray-50 ${
                        errMinta.bukti ? "border-red-500" : "border-gray-300"
                      }`}
                  >
                    <FileText size={18} />
                    Pilih berkas PDF
                  </button>
                )}

                <p className="mt-1 text-xs text-gray-400">
                  PDF, maksimal 2 MB. Boleh dilampirkan sebagai arsip, mis. surat persetujuan.
                </p>
                {errMinta.bukti && <p className="mt-1 text-xs text-red-500">{errMinta.bukti}</p>}
              </div>

              <div>
                <label className="mb-2 block text-sm font-medium text-gray-700">Password</label>
                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                  <ChoiceButton
                    title="Acak otomatis"
                    desc="Sistem membuat password sementara yang kuat"
                    selected={modePassword === "ACAK"}
                    onClick={() => setModePassword("ACAK")}
                  />
                  <ChoiceButton
                    title="Saya tentukan"
                    desc="Ketik password sementara sendiri"
                    selected={modePassword === "MANUAL"}
                    onClick={() => setModePassword("MANUAL")}
                  />
                </div>

                {modePassword === "MANUAL" && (
                  <div className="mt-3">
                    <div className="relative">
                      <input
                        type={showPassword ? "text" : "password"}
                        value={input.password}
                        maxLength={72}
                        autoComplete="new-password"
                        onChange={(e) => handleChange("password", e.target.value)}
                        className={`${inputClass("password")} pr-10`}
                      />
                      <button
                        type="button"
                        onClick={() => setShowPassword((s) => !s)}
                        className="absolute top-1/2 right-3 -translate-y-1/2 text-gray-500"
                      >
                        {showPassword ? <Eye size={16} /> : <EyeOff size={16} />}
                      </button>
                    </div>
                    {errors.password && (
                      <p className="mt-1 text-xs text-red-500">{errors.password}</p>
                    )}
                    <ChecklistAturanPassword
                      password={input.password}
                      userName={input.user_name}
                      kebijakan={kebijakan}
                    />
                  </div>
                )}
              </div>
            </>
          ) : (
            <>
              <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    User Name <span className="text-red-500">*</span>
                  </label>
                  <input
                    type="text"
                    value={minta.user_name}
                    maxLength={100}
                    autoComplete="off"
                    placeholder="Contoh: AUDITOR LUAR"
                    onChange={(e) => ubahMinta("user_name", e.target.value.toUpperCase())}
                    className={kelasMinta("user_name")}
                  />
                  <p className="mt-1 text-xs text-gray-400">
                    Hanya huruf dan spasi. Dipakai untuk login.
                  </p>
                  {errMinta.user_name && (
                    <p className="mt-1 text-xs text-red-500">{errMinta.user_name}</p>
                  )}
                </div>

                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Level User <span className="text-red-500">*</span>
                  </label>
                  <SearchSelect
                    id="minta-user-level"
                    options={levelOptions}
                    value={minta.level_user_id}
                    onChange={(v) => ubahMinta("level_user_id", v)}
                    invalid={!!errMinta.level_user_id}
                    loading={levels.length === 0}
                    placeholder="-- Pilih level --"
                  />
                  {errMinta.level_user_id && (
                    <p className="mt-1 text-xs text-red-500">{errMinta.level_user_id}</p>
                  )}
                </div>

                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Perusahaan <span className="text-red-500">*</span>
                  </label>
                  <SearchSelect
                    id="minta-user-perusahaan"
                    options={perusahaanOptions}
                    value={minta.kd_perusahaan}
                    onChange={(v) => ubahMinta("kd_perusahaan", v)}
                    invalid={!!errMinta.kd_perusahaan}
                    loading={opsi === null}
                    placeholder="-- Pilih perusahaan --"
                  />
                  {errMinta.kd_perusahaan && (
                    <p className="mt-1 text-xs text-red-500">{errMinta.kd_perusahaan}</p>
                  )}
                </div>

                <div>
                  <label className="mb-1 block text-sm font-medium text-gray-700">
                    Penanggung jawab <span className="text-red-500">*</span>
                  </label>
                  <SearchSelect
                    id="minta-user-pj"
                    options={penanggungJawabOptions}
                    value={minta.kd_karyawan_penanggung_jawab}
                    onChange={(v) => ubahMinta("kd_karyawan_penanggung_jawab", v)}
                    invalid={!!errMinta.kd_karyawan_penanggung_jawab}
                    loading={opsi === null}
                    placeholder="-- Cari nama atau nomor induk --"
                  />
                  <p className="mt-1 text-xs text-gray-400">
                    Karyawan aktif yang bertanggung jawab atas akun ini.
                  </p>
                  {errMinta.kd_karyawan_penanggung_jawab && (
                    <p className="mt-1 text-xs text-red-500">
                      {errMinta.kd_karyawan_penanggung_jawab}
                    </p>
                  )}
                </div>
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Alasan pembuatan akun <span className="text-red-500">*</span>
                </label>
                <textarea
                  value={minta.alasan}
                  rows={3}
                  maxLength={500}
                  onChange={(e) => ubahMinta("alasan", e.target.value.toUpperCase())}
                  placeholder="Contoh: AUDITOR EKSTERNAL UNTUK AUDIT TAHUNAN"
                  className={kelasMinta("alasan")}
                />
                {errMinta.alasan && <p className="mt-1 text-xs text-red-500">{errMinta.alasan}</p>}
              </div>

              <div className="max-w-xs">
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Masa berlaku (hari) <span className="text-red-500">*</span>
                </label>
                <input
                  type="number"
                  min={1}
                  max={365}
                  value={minta.masa_berlaku_hari}
                  onChange={(e) => ubahMinta("masa_berlaku_hari", e.target.value)}
                  className={kelasMinta("masa_berlaku_hari")}
                />
                <p className="mt-1 text-xs text-gray-400">
                  1 sampai 365 hari, dihitung sejak permintaan disetujui. Setelah itu akun nonaktif
                  otomatis.
                </p>
                {errMinta.masa_berlaku_hari && (
                  <p className="mt-1 text-xs text-red-500">{errMinta.masa_berlaku_hari}</p>
                )}
              </div>

              <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">
                  Berkas bukti <span className="text-red-500">*</span>
                </label>

                <input
                  ref={fileInput}
                  type="file"
                  accept="application/pdf,.pdf"
                  onChange={handleFile}
                  className="hidden"
                />

                {bukti ? (
                  <div
                    className="flex items-center justify-between gap-3 rounded-lg border
                      border-gray-300 px-3 py-2"
                  >
                    <div className="flex min-w-0 items-center gap-2">
                      <FileText size={18} className="flex-shrink-0 text-red-500" />
                      <span className="truncate text-sm text-gray-700">{bukti.name}</span>
                      <span className="flex-shrink-0 text-xs text-gray-400">
                        {teksUkuran(bukti.size)}
                      </span>
                    </div>
                    <button
                      type="button"
                      onClick={() => setBukti(null)}
                      title="Buang berkas"
                      className="rounded-lg p-1.5 text-red-500 transition hover:bg-red-50"
                    >
                      <Trash2 size={16} />
                    </button>
                  </div>
                ) : (
                  <button
                    type="button"
                    onClick={() => fileInput.current?.click()}
                    className={`flex w-full items-center justify-center gap-2 rounded-lg border
                      border-dashed px-3 py-2 text-sm text-gray-600 transition hover:bg-gray-50 ${
                        errMinta.bukti ? "border-red-500" : "border-gray-300"
                      }`}
                  >
                    <FileText size={18} />
                    Pilih berkas PDF
                  </button>
                )}

                <p className="mt-1 text-xs text-gray-400">
                  PDF, maksimal 2 MB. Contoh: surat penugasan atau persetujuan perusahaan yang
                  menyatakan akun ini sah.
                </p>
                {errMinta.bukti && <p className="mt-1 text-xs text-red-500">{errMinta.bukti}</p>}
              </div>
            </>
          )}
        </div>
      )}
    </ModalShell>
  );
}
