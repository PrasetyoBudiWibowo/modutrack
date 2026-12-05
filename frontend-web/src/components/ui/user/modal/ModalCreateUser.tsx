"use client";

import { useEffect, useMemo, useState } from "react";
import { Eye, EyeOff, LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import ModalShell from "@/src/components/ui/common/ModalShell";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import { ChoiceButton } from "@/src/components/ui/common/FormParts";
import ChecklistAturanPassword from "@/src/components/ui/user/ChecklistAturanPassword";
import TampilPasswordSementara from "@/src/components/ui/user/TampilPasswordSementara";
import {
  getUserLevels,
  type UserLevel,
} from "@/service/user/userManagementService";
import {
  createUserBaru,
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
}

type ModePassword = "ACAK" | "MANUAL";

const initialInput: UserBaruInput = {
  user_name: "",
  level_user_id: "",
  email: "",
  password: "",
};

export default function ModalCreateUser({ onClose, onSuccess }: Props) {
  const kebijakan = useKebijakanPassword();
  const [input, setInput] = useState<UserBaruInput>(initialInput);
  const [modePassword, setModePassword] = useState<ModePassword>("ACAK");
  const [showPassword, setShowPassword] = useState(false);
  const [levels, setLevels] = useState<UserLevel[]>([]);
  const [errors, setErrors] = useState<UserBaruInputErrors>({});
  const [loading, setLoading] = useState(false);
  const [hasil, setHasil] = useState<UserBaruHasil | null>(null);

  useEffect(() => {
    let active = true;

    getUserLevels()
      .then((res) => active && setLevels(res.data ?? []))
      .catch(console.error);

    return () => {
      active = false;
    };
  }, []);

  const levelOptions = useMemo(
    () => levels.map((l) => ({ value: String(l.id), label: l.level_user })),
    [levels],
  );

  const handleChange = (field: keyof UserBaruInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setErrors((prev) => ({ ...prev, [field]: "" }));
  };

  const validate = () => {
    const e: UserBaruInputErrors = {};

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

  const handleSave = async () => {
    if (!validate()) return;

    try {
      setLoading(true);

      const result = await createUserBaru({
        ...input,
        user_name: input.user_name.trim(),
        password: modePassword === "MANUAL" ? input.password : "",
      });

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
          mapped[key as keyof UserBaruInput] = server[key][0];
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
    if (hasil) onSuccess();
    onClose();
  };

  const inputClass = (key: keyof UserBaruInput) =>
    `w-full rounded-lg border px-3 py-2 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
      errors[key] ? "border-red-500" : "border-gray-300"
    }`;

  return (
    <ModalShell
      title="Tambah User"
      subtitle={hasil ? "User berhasil dibuat" : "Buat akun user baru"}
      onClose={handleTutup}
      footer={
        hasil ? (
          <button
            onClick={handleTutup}
            className="rounded-lg bg-[#3b82f6] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#2563eb]">
            Selesai
          </button>
        ) : (
          <>
            <button
              onClick={handleTutup}
              disabled={loading}
              className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
              Batal
            </button>
            <button
              onClick={handleSave}
              disabled={loading}
              className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed disabled:opacity-50">
              {loading && <LoaderCircle size={16} className="animate-spin" />}
              {loading ? "Menyimpan..." : "Buat User"}
            </button>
          </>
        )
      }>
      {hasil ? (
        <TampilPasswordSementara
          userName={hasil.user_name}
          passwordSementara={hasil.password_sementara}
          wajibGanti={hasil.wajib_ganti_password}
        />
      ) : (
        <div className="space-y-5">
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
              onChange={(e) =>
                handleChange("user_name", e.target.value.toUpperCase())
              }
              className={inputClass("user_name")}
            />
            <p className="mt-1 text-xs text-gray-400">
              Hanya huruf dan spasi. Dipakai user untuk login.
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
              <p className="mt-1 text-xs text-red-500">
                {errors.level_user_id}
              </p>
            )}
          </div>

          <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
              Email{" "}
              <span className="text-xs font-normal text-gray-400">
                (opsional)
              </span>
            </label>
            <input
              type="email"
              value={input.email}
              maxLength={150}
              autoComplete="off"
              onChange={(e) => handleChange("email", e.target.value)}
              className={inputClass("email")}
            />
            {errors.email && (
              <p className="mt-1 text-xs text-red-500">{errors.email}</p>
            )}
          </div>

          <div>
            <label className="mb-2 block text-sm font-medium text-gray-700">
              Password
            </label>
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
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500">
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
        </div>
      )}
    </ModalShell>
  );
}
