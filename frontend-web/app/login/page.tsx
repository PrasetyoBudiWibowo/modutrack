"use client";

import { useState, useEffect } from "react";
import AuthCard from "../components/AuthCard";
import api from "@/service/api";
import { FaEye, FaEyeSlash } from "react-icons/fa";
import Swal from "sweetalert2";
import axios from "axios";
import { useRouter } from "next/navigation";
import { checkSession } from "@/service/auth/authService";
import { resolvePostLoginPath } from "@/src/lib/postLogin";

type DataInput = {
  user_name: string;
  password: string;
};

const initialState: DataInput = {
  user_name: "",
  password: "",
};

type ErrorResponse = {
  message?: string;
  errors?: Record<string, string[]>;
};

export default function LoginPage() {
  const [dataInput, setDataInput] = useState<DataInput>(initialState);
  const [errors, setErrors] = useState<Partial<DataInput>>({});
  const [showPassword, setShowPassword] = useState(false);
  const [checkingAuth, setCheckingAuth] = useState(true);
  const [loading, setLoading] = useState(false);

  const router = useRouter();

  useEffect(() => {
    const checkAuth = async () => {
      try {
        const pesan = sessionStorage.getItem("pesan_login");

        if (pesan) {
          sessionStorage.removeItem("pesan_login");
          Swal.fire({
            icon: "info",
            title: "Anda keluar dari sistem",
            text: pesan,
            confirmButtonText: "OK",
          });
        }
      } catch {
        // Penyimpanan tidak tersedia
      }

      try {
        const res = await checkSession();

        if (res.status === "authenticated" && res.user) {
          if (res.user.wajib_ganti_password) {
            router.replace("/ganti-password");
            return;
          }

          const path = await resolvePostLoginPath(res.user.level_user_id);

          await Swal.fire({
            icon: "info",
            title: "Sudah Login",
            text: "Anda sudah login",
            confirmButtonText: "OK",
          });

          router.replace(path);
          return;
        }
      } finally {
        setCheckingAuth(false);
      }
    };

    checkAuth();
  }, []);

  if (checkingAuth) return null;

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;

    setDataInput((prev) => ({
      ...prev,
      [name]: name === "user_name" ? value.toUpperCase() : value,
    }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    const newErrors: Partial<DataInput> = {};

    if (!dataInput.user_name) {
      newErrors.user_name = "User name tidak boleh kosong";
    }

    if (!dataInput.password) {
      newErrors.password = "Password tidak boleh kosong";
    }

    if (Object.keys(newErrors).length > 0) {
      setErrors(newErrors);
      return;
    }

    setErrors({});
    setLoading(true);

    try {
      const res = await api.post("/login", dataInput);

      if (res.data.status !== "success") {
        Swal.fire({
          icon: "warning",
          title: "Gagal",
          text: res.data.message,
        });

        return;
      }

      localStorage.setItem("token", res.data.token);

      if (res.data.user.wajib_ganti_password) {
        await Swal.fire({
          icon: "info",
          title: "Ganti password",
          text: "Anda wajib mengganti password terlebih dahulu.",
          confirmButtonText: "OK",
        });

        setDataInput(initialState);
        router.replace("/ganti-password");
        return;
      }

      const path = await resolvePostLoginPath(res.data.user.level_user_id);

      await Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: res.data.message,
        timer: 500,
        showConfirmButton: false,
      });

      setDataInput(initialState);

      router.replace(path);
    } catch (err: unknown) {
      let message = "Terjadi kesalahan";

      if (axios.isAxiosError<ErrorResponse>(err)) {
        const errorData = err.response?.data;

        if (errorData?.errors) {
          const formattedErrors: Partial<DataInput> = {};

          Object.entries(errorData.errors).forEach(([key, value]) => {
            formattedErrors[key as keyof DataInput] = value[0];
          });

          setErrors(formattedErrors);
          return;
        }

        if (errorData?.message) {
          message = errorData.message;
        }
      }

      Swal.fire({
        icon: "error",
        title: "Error",
        text: message,
      });
    } finally {
      setLoading(false);
    }
  };

  return (
    <AuthCard title="Login">
      <form onSubmit={handleSubmit} className="space-y-5">
        <div>
          <input
            type="text"
            name="user_name"
            placeholder="Username"
            autoComplete="off"
            value={dataInput.user_name}
            onChange={handleChange}
            className={`w-full rounded-lg border px-3 py-2 transition focus:ring-2
              focus:ring-blue-400 focus:outline-none ${
                errors.user_name ? "border-red-500" : "border-gray-300"
              }`}
          />
          {errors.user_name && <p className="mt-1 text-xs text-red-500">{errors.user_name}</p>}
        </div>

        <div>
          <div className="relative">
            <input
              type={showPassword ? "text" : "password"}
              name="password"
              placeholder="Password"
              value={dataInput.password}
              onChange={handleChange}
              className={`w-full rounded-lg border px-3 py-2 pr-10 transition focus:ring-2
                focus:ring-blue-400 focus:outline-none ${
                  errors.password ? "border-red-500" : "border-gray-300"
                }`}
            />

            <button
              type="button"
              onClick={() => setShowPassword((prev) => !prev)}
              className="absolute top-1/2 right-3 -translate-y-1/2 text-gray-500"
            >
              {showPassword ? <FaEye /> : <FaEyeSlash />}
            </button>
          </div>

          {errors.password && <p className="mt-1 text-xs text-red-500">{errors.password}</p>}
        </div>

        {/* BUTTON */}
        <button
          type="submit"
          disabled={loading || !dataInput.user_name || !dataInput.password}
          className={`w-full rounded-lg py-2 text-white transition ${
            loading || !dataInput.user_name || !dataInput.password
              ? "cursor-not-allowed bg-gray-400"
              : "bg-blue-500 hover:bg-blue-600"
            }`}
        >
          {loading ? "Loading..." : "Login"}
        </button>
      </form>

      {/* BANTUAN */}
      <p className="mt-4 text-center text-sm text-gray-500">
        Lupa password? Hubungi administrator.
      </p>
    </AuthCard>
  );
}
