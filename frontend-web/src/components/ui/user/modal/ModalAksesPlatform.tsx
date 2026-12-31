"use client";

import { useState } from "react";
import { LoaderCircle, Monitor, Smartphone } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import { ubahAksesPlatformUser, type ManagedUser } from "@/service/user/userManagementService";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  user: ManagedUser;
  onClose: () => void;
  onSuccess: () => void;
}

export default function ModalAksesPlatform({ user, onClose, onSuccess }: Props) {
  const [web, setWeb] = useState(user.boleh_login_web !== "TIDAK");
  const [android, setAndroid] = useState(user.boleh_login_android !== "TIDAK");
  const [loading, setLoading] = useState(false);

  const awalWeb = user.boleh_login_web !== "TIDAK";
  const awalAndroid = user.boleh_login_android !== "TIDAK";
  const berubah = web !== awalWeb || android !== awalAndroid;
  const kosong = !web && !android;
  const akanDikeluarkan = [
    awalWeb && !web ? "Web" : null,
    awalAndroid && !android ? "Android" : null,
  ].filter(Boolean);

  const handleSave = async () => {
    if (kosong) return;

    try {
      setLoading(true);

      const result = await ubahAksesPlatformUser(user.kd_user, web, android);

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
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(error) });
    } finally {
      setLoading(false);
    }
  };

  const baris = [
    {
      label: "Website",
      ket: "Login lewat browser",
      ikon: <Monitor size={20} />,
      nilai: web,
      set: setWeb,
    },
    {
      label: "Aplikasi Android",
      ket: "Login lewat aplikasi di HP",
      ikon: <Smartphone size={20} />,
      nilai: android,
      set: setAndroid,
    },
  ];

  return (
    <ModalShell
      title="Boleh Login Di"
      subtitle={user.user_name}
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
            disabled={loading || !berubah || kosong}
            className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm
              font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed
              disabled:opacity-50"
          >
            {loading && <LoaderCircle size={16} className="animate-spin" />}
            {loading ? "Menyimpan..." : "Simpan"}
          </button>
        </>
      }
    >
      <div className="space-y-3">
        <p className="text-sm text-gray-500">
          Pilih di mana user ini boleh masuk. Menonaktifkan salah satu langsung mengeluarkan user
          dari platform itu.
        </p>

        {baris.map((b) => (
          <div
            key={b.label}
            className="flex items-center justify-between rounded-lg border border-gray-200
              bg-gray-50 p-3"
          >
            <div className="flex items-center gap-3">
              <div className="text-gray-500">{b.ikon}</div>
              <div>
                <p className="text-sm font-medium text-gray-700">{b.label}</p>
                <p className="text-xs text-gray-400">{b.ket}</p>
              </div>
            </div>
            <button
              type="button"
              disabled={loading}
              onClick={() => b.set(!b.nilai)}
              className={`relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2
              border-transparent transition-colors duration-200 focus:outline-none ${
                b.nilai ? "bg-blue-500" : "bg-gray-300"
              }`}
            >
              <span
                className={`inline-block h-5 w-5 transform rounded-full bg-white shadow
                transition-transform duration-200 ${b.nilai ? "translate-x-5" : "translate-x-0"}`}
              />
            </button>
          </div>
        ))}

        {kosong && (
          <p className="text-xs text-red-500">
            Minimal satu platform harus aktif. Untuk menutup akun sepenuhnya, gunakan tombol
            Nonaktifkan.
          </p>
        )}
        {!kosong && akanDikeluarkan.length > 0 && (
          <p className="text-xs text-amber-600">
            Sesi {akanDikeluarkan.join(" dan ")} milik user ini akan langsung berakhir.
          </p>
        )}
      </div>
    </ModalShell>
  );
}
