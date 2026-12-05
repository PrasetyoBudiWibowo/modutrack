"use client";

import { useState } from "react";
import { Eye, EyeOff, LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import { ChoiceButton } from "@/src/components/ui/common/FormParts";
import ChecklistAturanPassword from "@/src/components/ui/user/ChecklistAturanPassword";
import TampilPasswordSementara from "@/src/components/ui/user/TampilPasswordSementara";
import type { ManagedUser } from "@/service/user/userManagementService";
import {
  updatePasswordReset,
  type PasswordResetHasil,
} from "@/service/user/passwordUserService";
import { semuaAturanPasswordTerpenuhi } from "@/src/lib/aturanPassword";
import { useKebijakanPassword } from "@/src/hooks/useKebijakanPassword";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  user: ManagedUser;
  onClose: () => void;
  onSuccess: () => void;
}

type ModePassword = "ACAK" | "MANUAL";

export default function ModalResetPassword({
  user,
  onClose,
  onSuccess,
}: Props) {
  const kebijakan = useKebijakanPassword();
  const [modePassword, setModePassword] = useState<ModePassword>("ACAK");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const [hasil, setHasil] = useState<PasswordResetHasil | null>(null);

  const handleSave = async () => {
    if (
      modePassword === "MANUAL" &&
      !semuaAturanPasswordTerpenuhi(password, user.user_name, kebijakan)
    ) {
      setError("Password belum memenuhi semua aturan");
      return;
    }

    try {
      setLoading(true);

      const result = await updatePasswordReset(
        user.kd_user,
        modePassword === "MANUAL" ? password : "",
      );

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      setHasil(result.data as PasswordResetHasil);
    } catch (err) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(err) });
    } finally {
      setLoading(false);
    }
  };

  const handleTutup = () => {
    if (hasil) onSuccess();
    onClose();
  };

  return (
    <ModalShell
      title="Reset Password"
      subtitle={user.user_name}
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
              className="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-50">
              {loading && <LoaderCircle size={16} className="animate-spin" />}
              {loading ? "Memproses..." : "Reset Password"}
            </button>
          </>
        )
      }>
      {hasil ? (
        <TampilPasswordSementara
          userName={hasil.user_name}
          passwordSementara={hasil.password_sementara}
          wajibGanti
        />
      ) : (
        <div className="space-y-4">
          <p className="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
            Sesi {user.user_name} yang sedang aktif akan berakhir, kunci login
            dibuka, dan user <b>wajib mengganti password</b> saat login
            berikutnya.
          </p>

          <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <ChoiceButton
              title="Acak otomatis"
              desc="Sistem membuat password sementara yang kuat"
              selected={modePassword === "ACAK"}
              onClick={() => {
                setModePassword("ACAK");
                setError("");
              }}
            />
            <ChoiceButton
              title="Saya tentukan"
              desc="Ketik password sementara sendiri"
              selected={modePassword === "MANUAL"}
              onClick={() => setModePassword("MANUAL")}
            />
          </div>

          {modePassword === "MANUAL" && (
            <div>
              <div className="relative">
                <input
                  type={showPassword ? "text" : "password"}
                  value={password}
                  maxLength={72}
                  autoComplete="new-password"
                  onChange={(e) => {
                    setPassword(e.target.value);
                    setError("");
                  }}
                  className={`w-full rounded-lg border px-3 py-2 pr-10 transition focus:outline-none focus:ring-2 focus:ring-blue-400 ${
                    error ? "border-red-500" : "border-gray-300"
                  }`}
                />
                <button
                  type="button"
                  onClick={() => setShowPassword((s) => !s)}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500">
                  {showPassword ? <Eye size={16} /> : <EyeOff size={16} />}
                </button>
              </div>
              {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
              <ChecklistAturanPassword
                password={password}
                userName={user.user_name}
                kebijakan={kebijakan}
              />
            </div>
          )}
        </div>
      )}
    </ModalShell>
  );
}
