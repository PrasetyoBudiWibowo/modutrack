"use client";

import { useCallback, useEffect, useMemo, useState } from "react";
import {
  CalendarClock,
  History,
  KeyRound,
  LoaderCircle,
  RefreshCcw,
  ShieldAlert,
  Timer,
  Monitor,
  Smartphone,
} from "lucide-react";
import Swal from "sweetalert2";
import HelpPanel from "@/src/components/ui/common/HelpPanel";
import KelompokPengaturanKeamanan from "@/src/components/ui/keamanan/KelompokPengaturanKeamanan";
import ModalRiwayatPengaturanKeamanan from "@/src/components/ui/keamanan/modal/ModalRiwayatPengaturanKeamanan";
import ModalHitungUlangKadaluarsa from "@/src/components/ui/keamanan/modal/ModalHitungUlangKadaluarsa";
import {
  getDaftarPengaturanKeamanan,
  updatePengaturanKeamanan,
  type HasilUpdatePengaturanKeamanan,
  type PengaturanKeamananItem,
} from "@/service/keamanan/kelolaPengaturanKeamananService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatRibuan } from "@/src/lib/formatAngka";

const KUNCI_RIWAYAT_CEK = "sandi_riwayat_jumlah";
const KUNCI_RIWAYAT_SIMPAN = "sandi_riwayat_simpan";

const bentukNilai = (items: PengaturanKeamananItem[]): Record<string, string> =>
  Object.fromEntries(items.map((i) => [i.kunci, i.nilai]));

export default function KeamananPage() {
  const [items, setItems] = useState<PengaturanKeamananItem[]>([]);
  const [awal, setAwal] = useState<Record<string, string>>({});
  const [nilai, setNilai] = useState<Record<string, string>>({});
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [loading, setLoading] = useState(true);
  const [gagalMemuat, setGagalMemuat] = useState(false);
  const [saving, setSaving] = useState(false);
  const [showRiwayat, setShowRiwayat] = useState(false);
  const [showHitungUlang, setShowHitungUlang] = useState(false);

  const loadPengaturan = useCallback(async () => {
    try {
      setLoading(true);
      setGagalMemuat(false);

      const res = await getDaftarPengaturanKeamanan();
      const data: PengaturanKeamananItem[] = res.data ?? [];

      setItems(data);
      setAwal(bentukNilai(data));
      setNilai(bentukNilai(data));
      setErrors({});
    } catch (error) {
      console.error(error);
      setGagalMemuat(true);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadPengaturan();
  }, [loadPengaturan]);

  const kunciBerubah = useMemo(
    () => items.filter((i) => nilai[i.kunci] !== awal[i.kunci]).map((i) => i.kunci),
    [items, nilai, awal],
  );
  const adaPerubahan = kunciBerubah.length > 0;

  const perKelompok = (kelompok: PengaturanKeamananItem["kelompok"]) =>
    items.filter((i) => i.kelompok === kelompok);

  const sesiPlatform = (android: boolean) =>
    perKelompok("SESI").filter((i) => i.kunci.endsWith("_android") === android);

  const handleChange = (kunci: string, value: string) => {
    setNilai((prev) => ({ ...prev, [kunci]: value }));
    setErrors((prev) => ({ ...prev, [kunci]: "" }));
  };

  const validate = (): boolean => {
    const e: Record<string, string> = {};

    for (const item of items) {
      if (!kunciBerubah.includes(item.kunci)) continue;

      if (item.tipe === "ANGKA") {
        const teks = nilai[item.kunci] ?? "";

        if (teks === "") {
          e[item.kunci] = "Tidak boleh kosong";
          continue;
        }

        const angka = Number(teks);

        if (item.nilai_min !== null && angka < item.nilai_min) {
          e[item.kunci] = `Minimal ${formatRibuan(item.nilai_min)}`;
        } else if (item.nilai_maks !== null && angka > item.nilai_maks) {
          e[item.kunci] = `Maksimal ${formatRibuan(item.nilai_maks)}`;
        }
      }
    }

    const cek = Number(nilai[KUNCI_RIWAYAT_CEK] ?? 0);
    const simpan = Number(nilai[KUNCI_RIWAYAT_SIMPAN] ?? 0);

    if (!e[KUNCI_RIWAYAT_SIMPAN] && simpan < cek) {
      e[KUNCI_RIWAYAT_SIMPAN] =
        "Tidak boleh lebih kecil dari jumlah password yang tidak boleh dipakai ulang";
    }

    setErrors(e);
    return Object.keys(e).length === 0;
  };

  const handleBatalkan = () => {
    setNilai(awal);
    setErrors({});
  };

  const handleSimpan = async () => {
    if (!validate()) return;

    const konfirmasi = await Swal.fire({
      title: "Simpan pengaturan?",
      text: `${kunciBerubah.length} pengaturan keamanan akan diubah dan langsung berlaku.`,
      icon: "question",
      showCancelButton: true,
      confirmButtonText: "Ya, simpan",
      cancelButtonText: "Batal",
    });

    if (!konfirmasi.isConfirmed) return;

    try {
      setSaving(true);

      const usulan = Object.fromEntries(kunciBerubah.map((kunci) => [kunci, nilai[kunci]]));

      const result = await updatePengaturanKeamanan(usulan);

      if (!result.status) {
        Swal.fire({ icon: "error", title: "Gagal", text: result.message });
        return;
      }

      const data = result.data as HasilUpdatePengaturanKeamanan | null;
      const catatan: string[] = [result.message];

      if (data && data.riwayat_password_dihapus > 0) {
        catatan.push(`${data.riwayat_password_dihapus} riwayat password lama dihapus.`);
      }

      if (kunciBerubah.includes("sandi_kadaluarsa_hari")) {
        catatan.push(
          "Tanggal kadaluarsa user yang sudah ada tidak berubah. Gunakan tombol Hitung ulang jika perlu.",
        );
      }

      await Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: catatan.join(" "),
      });

      await loadPengaturan();
    } catch (error) {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: getErrorMessage(error),
      });
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      {showRiwayat && <ModalRiwayatPengaturanKeamanan onClose={() => setShowRiwayat(false)} />}

      {showHitungUlang && <ModalHitungUlangKadaluarsa onClose={() => setShowHitungUlang(false)} />}

      <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Pengaturan Keamanan</h1>
          <p className="mt-1 text-sm text-gray-500">
            Atur batas login, sesi, dan aturan password untuk semua user
          </p>
        </div>

        <div className="flex items-center gap-3">
          <button
            type="button"
            onClick={() => setShowRiwayat(true)}
            className="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white
              px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100"
          >
            <History size={16} />
            <span>Riwayat Perubahan</span>
          </button>
          <button
            type="button"
            onClick={loadPengaturan}
            disabled={loading || saving}
            className="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white
              px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100
              disabled:cursor-not-allowed disabled:opacity-50"
          >
            {loading ? (
              <LoaderCircle size={16} className="animate-spin" />
            ) : (
              <RefreshCcw size={16} />
            )}
            <span>Refresh</span>
          </button>
        </div>
      </div>

      <HelpPanel title="Cara kerja pengaturan keamanan">
        <p>
          Perubahan berlaku <b>langsung</b> setelah disimpan, tanpa perlu restart. Setiap perubahan
          dicatat di Riwayat Perubahan beserta siapa yang mengubah dan dari perangkat mana.
        </p>
        <p>
          Angka yang terlalu ketat bisa menyulitkan user, terutama yang jarang membuka sistem atau
          lanjut usia. Sesuaikan dengan SOP perusahaan.
        </p>
        <p>
          Akun super admin tidak pernah disuspend otomatis, dan password super admin yang lupa bisa
          direset lewat server.
        </p>
      </HelpPanel>

      {loading && items.length === 0 ? (
        <div
          className="flex items-center justify-center gap-2 rounded-2xl border border-gray-200
            bg-white py-16 text-sm text-gray-500"
        >
          <LoaderCircle size={18} className="animate-spin" />
          <span>Memuat pengaturan...</span>
        </div>
      ) : gagalMemuat ? (
        <div
          className="rounded-2xl border border-red-200 bg-red-50 px-5 py-8 text-center text-sm
            text-red-700"
        >
          Pengaturan gagal dimuat. Klik Refresh untuk mencoba lagi.
        </div>
      ) : (
        <>
          <KelompokPengaturanKeamanan
            judul="Login dan Penguncian Akun"
            deskripsi="Melindungi akun dari tebakan password"
            icon={<ShieldAlert size={20} />}
            items={perKelompok("LOGIN")}
            nilai={nilai}
            awal={awal}
            errors={errors}
            disabled={saving}
            onChange={handleChange}
          />

          <KelompokPengaturanKeamanan
            judul="Sesi Web"
            deskripsi="Kapan user otomatis dikeluarkan saat memakai website"
            icon={<Monitor size={20} />}
            items={sesiPlatform(false)}
            nilai={nilai}
            awal={awal}
            errors={errors}
            disabled={saving}
            onChange={handleChange}
          />

          <KelompokPengaturanKeamanan
            judul="Sesi Android"
            deskripsi="Kapan user otomatis dikeluarkan saat memakai aplikasi Android"
            icon={<Smartphone size={20} />}
            items={sesiPlatform(true)}
            nilai={nilai}
            awal={awal}
            errors={errors}
            disabled={saving}
            onChange={handleChange}
          />

          <KelompokPengaturanKeamanan
            judul="Password"
            deskripsi="Masa berlaku dan riwayat password"
            icon={<KeyRound size={20} />}
            items={perKelompok("SANDI")}
            nilai={nilai}
            awal={awal}
            errors={errors}
            disabled={saving}
            onChange={handleChange}
            footer={
              <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <p className="text-xs text-gray-500 md:max-w-xl">
                  Mengubah masa berlaku password tidak otomatis mengubah tanggal kadaluarsa user
                  yang sudah ada.
                  {adaPerubahan && " Simpan perubahan dulu sebelum menghitung ulang."}
                </p>
                <button
                  type="button"
                  onClick={() => setShowHitungUlang(true)}
                  disabled={adaPerubahan || saving}
                  className="inline-flex items-center justify-center gap-2 rounded-lg border
                    border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition
                    hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  <CalendarClock size={16} />
                  Hitung ulang kadaluarsa
                </button>
              </div>
            }
          />
        </>
      )}

      {adaPerubahan && (
        <div
          className="sticky bottom-4 z-20 flex flex-col gap-3 rounded-2xl border border-amber-200
            bg-amber-50 px-5 py-3 shadow-lg sm:flex-row sm:items-center sm:justify-between"
        >
          <p className="text-sm text-amber-800">
            <b>{kunciBerubah.length}</b> pengaturan diubah dan belum disimpan
          </p>
          <div className="flex gap-3">
            <button
              type="button"
              onClick={handleBatalkan}
              disabled={saving}
              className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium
                text-gray-700 transition hover:bg-gray-100 disabled:opacity-50"
            >
              Batalkan
            </button>
            <button
              type="button"
              onClick={handleSimpan}
              disabled={saving}
              className="inline-flex items-center gap-2 rounded-lg bg-[#3b82f6] px-4 py-2 text-sm
                font-medium text-white transition hover:bg-[#2563eb] disabled:cursor-not-allowed
                disabled:opacity-50"
            >
              {saving && <LoaderCircle size={16} className="animate-spin" />}
              {saving ? "Menyimpan..." : "Simpan Perubahan"}
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
