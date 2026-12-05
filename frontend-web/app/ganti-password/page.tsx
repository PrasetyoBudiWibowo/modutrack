"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { Eye, EyeOff, LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import axios from "axios";
import AuthCard from "../components/AuthCard";
import ChecklistAturanPassword from "@/src/components/ui/user/ChecklistAturanPassword";
import { checkSession, logout } from "@/service/auth/authService";
import {
  updatePasswordSendiri,
  type PasswordSendiriInput,
} from "@/service/user/passwordUserService";
import { semuaAturanPasswordTerpenuhi } from "@/src/lib/aturanPassword";
import { useKebijakanPassword } from "@/src/hooks/useKebijakanPassword";
import { resolvePostLoginPath } from "@/src/lib/postLogin";
import { getErrorMessage } from "@/src/lib/errorMessage";

const initialInput: PasswordSendiriInput = {
  password_lama: "",
  password_baru: "",
  password_baru_confirmation: "",
};

export default function GantiPasswordPage() {
  const router = useRouter();
  const kebijakan = useKebijakanPassword();

  const [checkingAuth, setCheckingAuth] = useState(true);
  const [userName, setUserName] = useState("");
  const [levelUserId, setLevelUserId] = useState(0);
  const [wajibGanti, setWajibGanti] = useState(false);

  const [input, setInput] = useState<PasswordSendiriInput>(initialInput);
  const [showPassword, setShowPassword] = useState(false);
  const [pesanError, setPesanError] = useState("");
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    const cekLogin = async () => {
      const res = await checkSession();

      if (res.status !== "authenticated" || !res.user) {
        router.replace("/login");
        return;
      }

      setUserName(res.user.user_name);
      setLevelUserId(res.user.level_user_id);
      setWajibGanti(!!res.user.wajib_ganti_password);
      setCheckingAuth(false);
    };

    cekLogin();
  }, [router]);

  if (checkingAuth) return null;

  const handleChange = (field: keyof PasswordSendiriInput, value: string) => {
    setInput((prev) => ({ ...prev, [field]: value }));
    setPesanError("");
  };

  const aturanTerpenuhi = semuaAturanPasswordTerpenuhi(
    input.password_baru,
    userName,
    kebijakan,
  );
  const konfirmasiCocok =
    input.password_baru !== "" &&
    input.password_baru === input.password_baru_confirmation;
  const bolehKirim =
    !loading &&
    input.password_lama !== "" &&
    aturanTerpenuhi &&
    konfirmasiCocok;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!bolehKirim) return;

    try {
      setLoading(true);
      setPesanError("");

      const result = await updatePasswordSendiri(input);

      if (!result.status) {
        setPesanError(result.message);
        return;
      }

      await Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: result.message,
        timer: 1200,
        showConfirmButton: false,
      });

      const path = await resolvePostLoginPath(levelUserId);
      router.replace(path);
    } catch (err) {
      if (axios.isAxiosError(err) && err.response?.status === 429) {
        setPesanError(
          "Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.",
        );
      } else {
        setPesanError(getErrorMessage(err));
      }
    } finally {
      setLoading(false);
    }
  };

  const handleKeluar = async () => {
    try {
      await logout();
    } catch {
      // abaikan, token tetap dihapus di sisi browser
    }
    localStorage.removeItem("token");
    router.replace("/login");
  };

  const inputClass =
    "w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 transition focus:outline-none focus:ring-2 focus:ring-blue-400";

  return (
    <AuthCard title="Ganti Password">
      {wajibGanti && (
        <p className="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
          Demi keamanan akun, Anda <b>wajib mengganti password</b> sebelum
          melanjutkan.
        </p>
      )}

      <form onSubmit={handleSubmit} className="space-y-4">
        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Password lama
          </label>
          <div className="relative">
            <input
              type={showPassword ? "text" : "password"}
              value={input.password_lama}
              maxLength={72}
              autoComplete="current-password"
              onChange={(e) => handleChange("password_lama", e.target.value)}
              className={inputClass}
            />
            <button
              type="button"
              onClick={() => setShowPassword((s) => !s)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500">
              {showPassword ? <Eye size={16} /> : <EyeOff size={16} />}
            </button>
          </div>
          {wajibGanti && (
            <p className="mt-1 text-xs text-gray-400">
              Isi dengan password sementara yang diberikan administrator.
            </p>
          )}
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Password baru
          </label>
          <input
            type={showPassword ? "text" : "password"}
            value={input.password_baru}
            maxLength={72}
            autoComplete="new-password"
            onChange={(e) => handleChange("password_baru", e.target.value)}
            className={inputClass}
          />
          <ChecklistAturanPassword
            password={input.password_baru}
            userName={userName}
            kebijakan={kebijakan}
          />
        </div>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Ulangi password baru
          </label>
          <input
            type={showPassword ? "text" : "password"}
            value={input.password_baru_confirmation}
            maxLength={72}
            autoComplete="new-password"
            onChange={(e) =>
              handleChange("password_baru_confirmation", e.target.value)
            }
            className={inputClass}
          />
          {input.password_baru_confirmation !== "" && !konfirmasiCocok && (
            <p className="mt-1 text-xs text-red-500">
              Konfirmasi password belum sama
            </p>
          )}
        </div>

        {pesanError && (
          <p className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">
            {pesanError}
          </p>
        )}

        <button
          type="submit"
          disabled={!bolehKirim}
          className={`inline-flex w-full items-center justify-center gap-2 rounded-lg py-2 text-white transition ${
            bolehKirim
              ? "bg-blue-500 hover:bg-blue-600"
              : "cursor-not-allowed bg-gray-400"
          }`}>
          {loading && <LoaderCircle size={16} className="animate-spin" />}
          {loading ? "Menyimpan..." : "Simpan Password Baru"}
        </button>

        {wajibGanti ? (
          <button
            type="button"
            onClick={handleKeluar}
            className="w-full text-center text-sm text-gray-500 hover:text-gray-700 hover:underline">
            Keluar
          </button>
        ) : (
          <button
            type="button"
            onClick={() => router.back()}
            className="w-full text-center text-sm text-gray-500 hover:text-gray-700 hover:underline">
            Kembali
          </button>
        )}
      </form>
    </AuthCard>
  );
}
