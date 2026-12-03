"use client";

import { useState } from "react";
import { Check, Copy } from "lucide-react";

interface Props {
  userName: string;
  passwordSementara: string | null;
  wajibGanti: boolean;
}

export default function TampilPasswordSementara({
  userName,
  passwordSementara,
  wajibGanti,
}: Props) {
  const [tersalin, setTersalin] = useState(false);
  const [gagalSalin, setGagalSalin] = useState(false);

  const salin = async () => {
    if (!passwordSementara) return;

    try {
      await navigator.clipboard.writeText(passwordSementara);
      setTersalin(true);
      setGagalSalin(false);
      setTimeout(() => setTersalin(false), 2000);
    } catch {
      setGagalSalin(true);
    }
  };

  return (
    <div className="space-y-4">
      <div className="rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800">
        Berhasil untuk <b>{userName}</b>.
      </div>

      {passwordSementara ? (
        <div className="space-y-2">
          <p className="text-sm font-medium text-gray-700">
            Password sementara
          </p>
          <div className="flex items-center gap-2">
            <code className="flex-1 select-all break-all rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 font-mono text-base tracking-wide text-gray-800">
              {passwordSementara}
            </code>
            <button
              type="button"
              onClick={salin}
              className="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100">
              {tersalin ? <Check size={16} /> : <Copy size={16} />}
              {tersalin ? "Tersalin" : "Salin"}
            </button>
          </div>
          {gagalSalin && (
            <p className="text-xs text-red-500">
              Gagal menyalin, silakan blok dan salin manual.
            </p>
          )}
          <p className="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
            Catat atau salin sekarang. Password ini <b>hanya tampil sekali</b>{" "}
            dan tidak bisa dilihat lagi setelah jendela ini ditutup.
          </p>
        </div>
      ) : (
        <p className="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
          Password sesuai yang Anda tentukan sendiri.
        </p>
      )}

      {wajibGanti && (
        <p className="text-xs text-gray-500">
          User wajib mengganti password saat login pertama.
        </p>
      )}
    </div>
  );
}
