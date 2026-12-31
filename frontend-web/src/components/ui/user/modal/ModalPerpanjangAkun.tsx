"use client";

import { useState } from "react";
import { LoaderCircle } from "lucide-react";
import Swal from "sweetalert2";
import ModalShell from "@/src/components/ui/common/ModalShell";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { perpanjangAkun } from "@/service/user/userPermintaanService";
import type { ManagedUser } from "@/service/user/userManagementService";
import { formatTanggal, sisaHari, tanggalISO } from "@/src/lib/userStatus";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  user: ManagedUser;
  onClose: () => void;
  onSuccess: () => void;
}

const MAKS_HARI = 365;

const PRESETS = [
  { label: "30 hari", days: 30 },
  { label: "90 hari", days: 90 },
  { label: "180 hari", days: 180 },
  { label: "365 hari", days: 365 },
];

export default function ModalPerpanjangAkun({ user, onClose, onSuccess }: Props) {
  const [tanggal, setTanggal] = useState(() => {
    const sekarang = (user.berlaku_sampai ?? "").slice(0, 10);

    return sekarang && sekarang >= tanggalISO(0) ? sekarang : tanggalISO(90);
  });
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  const lewat = (sisaHari(user.berlaku_sampai) ?? 0) < 0 && !!user.berlaku_sampai;

  const handleSave = async () => {
    if (!tanggal) {
      setError("Tanggal berlaku wajib diisi");
      return;
    }

    if (tanggal < tanggalISO(0)) {
      setError("Tanggal tidak boleh sebelum hari ini");
      return;
    }

    if (tanggal > tanggalISO(MAKS_HARI)) {
      setError(`Masa berlaku maksimal ${MAKS_HARI} hari dari hari ini`);
      return;
    }

    try {
      setLoading(true);

      const result = await perpanjangAkun(user.kd_user, tanggal);

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: result.message,
        timer: 1800,
        showConfirmButton: false,
      });

      onClose();
      onSuccess();
    } catch (err) {
      Swal.fire({ icon: "error", title: "Gagal", text: getErrorMessage(err) });
    } finally {
      setLoading(false);
    }
  };

  return (
    <ModalShell
      title="Perpanjang Masa Berlaku"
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
            disabled={loading}
            className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm
              font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed
              disabled:opacity-50"
          >
            {loading && <LoaderCircle size={16} className="animate-spin" />}
            {loading ? "Menyimpan..." : "Perpanjang"}
          </button>
        </>
      }
    >
      <div className="space-y-4">
        <p className="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600">
          {user.berlaku_sampai ? (
            <>
              Berlaku sampai <b>{formatTanggal(user.berlaku_sampai)}</b>
              {lewat && " (sudah lewat)"}.
            </>
          ) : (
            "Akun ini belum punya batas masa berlaku."
          )}
        </p>

        <div>
          <label className="mb-1 block text-sm font-medium text-gray-700">
            Berlaku sampai <span className="text-red-500">*</span>
          </label>
          <InputTanggal
            value={tanggal}
            min={tanggalISO(0)}
            max={tanggalISO(MAKS_HARI)}
            invalid={!!error}
            onChange={(iso) => {
              setTanggal(iso);
              setError("");
            }}
          />
          <div className="mt-2 flex flex-wrap gap-2">
            {PRESETS.map((p) => (
              <button
                key={p.days}
                type="button"
                onClick={() => {
                  setTanggal(tanggalISO(p.days));
                  setError("");
                }}
                className="rounded-lg border border-gray-300 px-2.5 py-1 text-xs text-gray-600
                  transition hover:bg-gray-50"
              >
                {p.label} dari hari ini
              </button>
            ))}
          </div>
          {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
          <p className="mt-1 text-xs text-gray-400">
            Maksimal {MAKS_HARI} hari dari hari ini.
            {lewat && " Akun yang nonaktif karena masa berlakunya lewat akan aktif kembali."}
          </p>
        </div>
      </div>
    </ModalShell>
  );
}
