"use client";

import { useEffect, useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import { ChoiceButton } from "@/src/components/ui/common/FormParts";
import {
  getPratinjauHitungUlangKadaluarsa,
  updateHitungUlangKadaluarsa,
  type ModeHitungUlangKadaluarsa,
  type PratinjauHitungUlangKadaluarsa,
} from "@/service/keamanan/kelolaPengaturanKeamananService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatRibuan } from "@/src/lib/formatAngka";

interface Props {
  onClose: () => void;
}

export default function ModalHitungUlangKadaluarsa({ onClose }: Props) {
  const [mode, setMode] = useState<ModeHitungUlangKadaluarsa>("DARI_HARI_INI");
  const [pratinjau, setPratinjau] =
    useState<PratinjauHitungUlangKadaluarsa | null>(null);
  const [pesanError, setPesanError] = useState("");
  const [loadingPratinjau, setLoadingPratinjau] = useState(true);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    let active = true;

    setLoadingPratinjau(true);
    setPesanError("");

    getPratinjauHitungUlangKadaluarsa(mode)
      .then((res) => {
        if (!active) return;
        setPratinjau(res.data as PratinjauHitungUlangKadaluarsa);
      })
      .catch((err) => {
        if (!active) return;
        setPratinjau(null);
        setPesanError(getErrorMessage(err));
      })
      .finally(() => active && setLoadingPratinjau(false));

    return () => {
      active = false;
    };
  }, [mode]);

  const handleTerapkan = async () => {
    try {
      setLoading(true);

      const result = await updateHitungUlangKadaluarsa(mode);

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      await Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: result.message,
        timer: 2000,
        showConfirmButton: false,
      });

      onClose();
    } catch (err) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(err) });
    } finally {
      setLoading(false);
    }
  };

  return (
    <ModalShell
      title="Hitung Ulang Tanggal Kadaluarsa"
      subtitle="Berlaku untuk semua user yang tidak sedang wajib ganti password"
      onClose={onClose}
      maxWidth="max-w-lg"
      footer={
        <>
          <button
            onClick={onClose}
            disabled={loading}
            className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50">
            Batal
          </button>
          <button
            onClick={handleTerapkan}
            disabled={loading || loadingPratinjau || !pratinjau}
            className="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-50">
            {loading && <LoaderCircle size={16} className="animate-spin" />}
            {loading ? "Memproses..." : "Terapkan"}
          </button>
        </>
      }>
      <div className="space-y-4">
        <p className="text-sm text-gray-600">
          Mengubah masa berlaku password tidak otomatis mengubah tanggal
          kadaluarsa user yang sudah ada. Pilih cara menghitung ulang:
        </p>

        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
          <ChoiceButton
            title="Mulai dari hari ini"
            desc="Semua user mendapat masa berlaku penuh dari hari ini"
            selected={mode === "DARI_HARI_INI"}
            onClick={() => setMode("DARI_HARI_INI")}
          />
          <ChoiceButton
            title="Dari tanggal ganti password"
            desc="Dihitung dari kapan user terakhir mengganti password"
            selected={mode === "DARI_TGL_GANTI"}
            onClick={() => setMode("DARI_TGL_GANTI")}
          />
        </div>

        <div className="rounded-lg bg-gray-50 px-3 py-3 text-sm">
          {loadingPratinjau ? (
            <span className="flex items-center gap-2 text-gray-500">
              <LoaderCircle size={16} className="animate-spin" />
              Menghitung pratinjau...
            </span>
          ) : pesanError ? (
            <span className="text-red-600">{pesanError}</span>
          ) : pratinjau ? (
            <div className="space-y-1 text-gray-700">
              <p>
                Masa berlaku: <b>{formatRibuan(pratinjau.batas_hari)} hari</b>
              </p>
              <p>
                User yang dihitung ulang:{" "}
                <b>{formatRibuan(pratinjau.jumlah_user)}</b>
              </p>
              <p
                className={
                  pratinjau.jumlah_langsung_kadaluarsa > 0
                    ? "font-medium text-amber-700"
                    : ""
                }>
                User yang langsung wajib ganti password:{" "}
                <b>{formatRibuan(pratinjau.jumlah_langsung_kadaluarsa)}</b>
              </p>
            </div>
          ) : null}
        </div>

        <p className="text-xs text-gray-400">
          Akun Anda sendiri termasuk dihitung. Jika passwordnya langsung
          kadaluarsa, Anda diminta menggantinya pada permintaan berikutnya.
        </p>
      </div>
    </ModalShell>
  );
}
