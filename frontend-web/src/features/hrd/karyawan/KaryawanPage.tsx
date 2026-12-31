"use client";

import { urlHalaman } from "@/src/lib/rute";
import { useCallback, useEffect, useRef, useState } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { toast } from "sonner";
import {
  ChevronLeft,
  ChevronRight,
  FilePen,
  KeyRound,
  LoaderCircle,
  Plus,
  RefreshCcw,
  Search,
  Users,
  X,
} from "lucide-react";
import {
  getKaryawan,
  getOpsiKaryawan,
  type KaryawanBaris,
  type KaryawanHalaman,
  type OpsiKaryawan,
  type StatusKerja,
} from "@/service/hrd/karyawanService";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { siapkanDraftBaru } from "@/service/hrd/karyawanDraftService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import AvatarKaryawan from "./AvatarKaryawan";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";

const STATUS_KERJA: Record<StatusKerja, { label: string; cls: string }> = {
  AKTIF: { label: "Aktif", cls: "bg-green-100 text-green-700" },
  CUTI_PANJANG: { label: "Cuti panjang", cls: "bg-amber-100 text-amber-700" },
  SKORSING: { label: "Skorsing", cls: "bg-orange-100 text-orange-700" },
  KELUAR: { label: "Keluar", cls: "bg-red-100 text-red-700" },
};

const BATAS_PERINGATAN_HARI = 30;

const inputCls =
  "rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100";

/**
 * Header tabel: menempel di atas saat isi tabel di-scroll.
 * Garis bawah memakai shadow karena border sel sticky ikut hilang saat scroll.
 */
const thCls =
  "sticky top-0 z-10 bg-gray-50 px-4 py-3 font-semibold shadow-[inset_0_-1px_0_#e5e7eb]";

/** Selisih hari kalender: positif bila $akhir setelah hari ini. */
const sisaHari = (akhir: string): number => {
  const a = new Date(`${akhir}T00:00:00`).getTime();
  const b = new Date(`${todayLocal()}T00:00:00`).getTime();
  return Math.round((a - b) / 86_400_000);
};

function BadgeKontrak({ k, href }: { k: KaryawanBaris; href: string }) {
  if (!k.tgl_akhir_kontrak || k.status_kerja === "KELUAR") return null;

  const sisa = sisaHari(k.tgl_akhir_kontrak);
  const kelas = "rounded-full px-2 py-0.5 text-xs font-medium transition hover:opacity-80";

  if (sisa < 0) {
    return (
      <Link href={href} title="Buka tab Kontrak" className={`${kelas} bg-red-100 text-red-700`}>
        Sudah berakhir
      </Link>
    );
  }

  if (sisa <= BATAS_PERINGATAN_HARI) {
    return (
      <Link href={href} title="Buka tab Kontrak" className={`${kelas} bg-amber-100 text-amber-700`}>
        {sisa === 0 ? "Berakhir hari ini" : `Berakhir ${sisa} hari lagi`}
      </Link>
    );
  }

  return null;
}

export default function KaryawanPage() {
  const izin = useIzinHalaman();
  const { module } = useParams<{ module: string }>();
  const router = useRouter();
  const [membuatDraft, setMembuatDraft] = useState(false);

  const [opsi, setOpsi] = useState<OpsiKaryawan | null>(null);

  const [cari, setCari] = useState("");
  const [q, setQ] = useState("");
  const [kdPerusahaan, setKdPerusahaan] = useState("");
  const [statusKerja, setStatusKerja] = useState<StatusKerja | "">("");
  const [kdJenisKontrak, setKdJenisKontrak] = useState("");
  const [berakhir, setBerakhir] = useState("");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(20);

  const [hasil, setHasil] = useState<KaryawanHalaman | null>(null);
  const [loading, setLoading] = useState(true);
  const [galat, setGalat] = useState<string | null>(null);

  // Hanya jawaban permintaan terbaru yang dipakai (mengetik cepat bisa menimbulkan beberapa permintaan)
  const permintaanTerakhir = useRef(0);

  const adaFilter =
    q !== "" ||
    kdPerusahaan !== "" ||
    statusKerja !== "" ||
    kdJenisKontrak !== "" ||
    berakhir !== "";

  // Pencarian menunggu pengguna berhenti mengetik
  useEffect(() => {
    const t = setTimeout(() => {
      setQ(cari.trim());
      setPage(1);
    }, 400);

    return () => clearTimeout(t);
  }, [cari]);

  useEffect(() => {
    getOpsiKaryawan()
      .then((r) => setOpsi(r.data))
      .catch((e) => console.error(e));
  }, []);

  const muat = useCallback(async () => {
    const nomor = ++permintaanTerakhir.current;
    setLoading(true);
    setGalat(null);

    try {
      const r = await getKaryawan({
        q,
        kd_perusahaan: kdPerusahaan,
        status_kerja: statusKerja,
        kd_jenis_kontrak: kdJenisKontrak,
        kontrak_berakhir_dalam: berakhir ? Number(berakhir) : undefined,
        page,
        per_page: perPage,
      });

      if (nomor === permintaanTerakhir.current) setHasil(r.data);
    } catch (error) {
      if (nomor === permintaanTerakhir.current) {
        setGalat(getErrorMessage(error, "Data karyawan gagal dimuat"));
      }
    } finally {
      if (nomor === permintaanTerakhir.current) setLoading(false);
    }
  }, [q, kdPerusahaan, statusKerja, kdJenisKontrak, berakhir, page, perPage]);

  useEffect(() => {
    muat();
  }, [muat]);

  const ubahFilter = (aksi: () => void) => {
    aksi();
    setPage(1);
  };

  const resetFilter = () => {
    setCari("");
    setQ("");
    setKdPerusahaan("");
    setStatusKerja("");
    setKdJenisKontrak("");
    setBerakhir("");
    setPage(1);
  };

  const total = hasil?.total ?? 0;
  const baris = hasil?.data ?? [];
  const dari = total === 0 ? 0 : ((hasil?.page ?? 1) - 1) * (hasil?.per_page ?? perPage) + 1;
  const sampai = dari === 0 ? 0 : dari + baris.length - 1;
  const halamanTerakhir = hasil?.last_page ?? 1;

  if (loading && !hasil && !galat) {
    return (
      <div className="flex items-center justify-center gap-2 py-24 text-gray-500">
        <LoaderCircle size={20} className="animate-spin" />
        <span>Memuat data...</span>
      </div>
    );
  }

  const tambahKaryawan = async () => {
    setMembuatDraft(true);

    try {
      const kd = await siapkanDraftBaru();
      router.push(urlHalaman(module, "karyawan", "draft", kd));
    } catch (error) {
      toast.error(getErrorMessage(error, "Draft karyawan gagal dibuat"));
      setMembuatDraft(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Karyawan</h1>
          <p className="mt-1 text-sm text-gray-500">
            {hasil ? `${total} karyawan${adaFilter ? " sesuai filter" : ""}` : "Daftar karyawan"}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          {izin.insert && (
            <>
              <Link
                href={urlHalaman(module, "karyawan", "draft")}
                className="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2
                  text-sm font-medium text-gray-700 transition hover:bg-gray-100"
              >
                <FilePen size={16} />
                <span>Draft saya</span>
              </Link>

              <button
                type="button"
                onClick={tambahKaryawan}
                disabled={membuatDraft}
                className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
                  font-medium text-white transition hover:bg-blue-600 disabled:cursor-not-allowed
                  disabled:opacity-60"
              >
                {membuatDraft ? (
                  <LoaderCircle size={16} className="animate-spin" />
                ) : (
                  <Plus size={16} />
                )}
                <span>Tambah Karyawan</span>
              </button>
            </>
          )}
        </div>
      </div>

      <div className="space-y-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
        <div className="flex flex-col gap-3 md:flex-row md:items-center">
          <div className="relative w-full md:max-w-sm">
            <Search size={18} className="absolute top-1/2 left-3 -translate-y-1/2 text-gray-400" />
            <input
              type="text"
              value={cari}
              onChange={(e) => setCari(e.target.value)}
              placeholder="Cari nama atau nomor induk..."
              className={`${inputCls} w-full pl-10`}
            />
          </div>

          <div className="flex flex-wrap items-center gap-3">
            <select
              value={kdPerusahaan}
              onChange={(e) => ubahFilter(() => setKdPerusahaan(e.target.value))}
              className={inputCls}
            >
              <option value="">Semua perusahaan</option>
              {opsi?.perusahaan.map((p) => (
                <option key={p.kd_perusahaan} value={p.kd_perusahaan}>
                  {p.nama}
                </option>
              ))}
            </select>

            <select
              value={statusKerja}
              onChange={(e) => ubahFilter(() => setStatusKerja(e.target.value as StatusKerja | ""))}
              className={inputCls}
            >
              <option value="">Semua status kerja</option>
              {(Object.keys(STATUS_KERJA) as StatusKerja[]).map((s) => (
                <option key={s} value={s}>
                  {STATUS_KERJA[s].label}
                </option>
              ))}
            </select>

            <select
              value={kdJenisKontrak}
              onChange={(e) => ubahFilter(() => setKdJenisKontrak(e.target.value))}
              className={inputCls}
            >
              <option value="">Semua jenis kontrak</option>
              {opsi?.jenis_kontrak.map((j) => (
                <option key={j.kd_jenis_kontrak} value={j.kd_jenis_kontrak}>
                  {j.nama}
                </option>
              ))}
            </select>

            <select
              value={berakhir}
              onChange={(e) => ubahFilter(() => setBerakhir(e.target.value))}
              className={inputCls}
            >
              <option value="">Semua masa kontrak</option>
              <option value="30">Berakhir ≤ 30 hari</option>
              <option value="60">Berakhir ≤ 60 hari</option>
              <option value="90">Berakhir ≤ 90 hari</option>
            </select>
          </div>

          <div className="flex items-center gap-2 md:ml-auto">
            {adaFilter && (
              <button
                type="button"
                onClick={resetFilter}
                className="inline-flex items-center gap-1 rounded-xl px-3 py-2 text-sm text-gray-600
                  transition hover:bg-gray-100"
              >
                <X size={16} />
                <span>Reset</span>
              </button>
            )}

            <button
              type="button"
              onClick={muat}
              disabled={loading}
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
      </div>

      {galat ? (
        <div className="rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
          <p className="text-sm text-red-700">{galat}</p>
          <button
            type="button"
            onClick={muat}
            className="mt-3 rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white
              transition hover:bg-red-700"
          >
            Coba lagi
          </button>
        </div>
      ) : (
        <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
          {/* Scroll vertikal ada di sini supaya header tabel bisa menempel di atas */}
          <div
            className={`max-h-[calc(100vh-20rem)] min-h-[240px] overflow-auto transition-opacity ${
              loading ? "opacity-60" : ""
            }`}
          >
            <table className="w-full min-w-[900px] text-left text-sm">
              <thead className="text-xs tracking-wide text-gray-500 uppercase">
                <tr>
                  <th className={thCls}>Karyawan</th>
                  <th className={thCls}>Penempatan</th>
                  <th className={thCls}>Atasan</th>
                  <th className={thCls}>Kontrak</th>
                  <th className={thCls}>Status kerja</th>
                  <th className={`${thCls} text-center`}>Akun</th>
                </tr>
              </thead>

              <tbody>
                {baris.map((k) => {
                  const status = k.status_kerja ? STATUS_KERJA[k.status_kerja] : null;

                  return (
                    <tr
                      key={k.kd_karyawan}
                      className="border-b border-gray-100 transition last:border-0
                        hover:bg-yellow-300"
                    >
                      <td className="px-4 py-3">
                        <div className="flex flex-col items-start gap-2">
                          <AvatarKaryawan url={k.foto_url} nama={k.nama_lengkap} />

                          <div>
                            <Link
                              href={urlHalaman(module, "karyawan", k.kd_karyawan)}
                              className="font-medium text-gray-800 transition hover:text-blue-600
                                hover:underline"
                            >
                              {k.nama_lengkap}
                            </Link>
                            <div
                              className="mt-0.5 flex flex-wrap items-center gap-x-3 text-xs
                                text-gray-500"
                            >
                              <span
                                className="rounded bg-gray-100 px-1.5 py-0.5 font-mono
                                  text-gray-600"
                              >
                                {k.nomor_induk}
                              </span>
                              {k.no_hp && <span>{k.no_hp}</span>}
                            </div>
                          </div>
                        </div>
                      </td>

                      <td className="px-4 py-3">
                        {k.jabatan ? (
                          <>
                            <div className="text-gray-800">{k.jabatan}</div>
                            <div className="mt-0.5 text-xs text-gray-500">
                              {[k.departemen ?? k.divisi, k.perusahaan].filter(Boolean).join(" · ")}
                            </div>
                          </>
                        ) : (
                          <span className="text-gray-400">Belum ditempatkan</span>
                        )}
                      </td>

                      <td className="px-4 py-3 text-gray-700">
                        {k.atasan ?? <span className="text-gray-400">-</span>}
                      </td>

                      <td className="px-4 py-3">
                        {k.jenis_kontrak ? (
                          <>
                            <div className="flex flex-wrap items-center gap-2">
                              <span className="text-gray-800">{k.jenis_kontrak}</span>
                              <BadgeKontrak
                                k={k}
                                href={`${urlHalaman(module, "karyawan", k.kd_karyawan)}?tab=kontrak`}
                              />
                            </div>
                            <div className="mt-0.5 text-xs text-gray-500">
                              {k.tgl_akhir_kontrak
                                ? `${formatTanggal(k.tgl_mulai_kontrak)} – ${formatTanggal(k.tgl_akhir_kontrak)}`
                                : `Sejak ${formatTanggal(k.tgl_mulai_kontrak)}`}
                            </div>
                          </>
                        ) : (
                          <span className="text-gray-400">Belum ada kontrak</span>
                        )}
                      </td>

                      <td className="px-4 py-3">
                        {status ? (
                          <span
                            className={`rounded-full px-2.5 py-1 text-xs font-medium ${status.cls}`}
                          >
                            {status.label}
                          </span>
                        ) : (
                          <span className="text-gray-400">-</span>
                        )}
                      </td>

                      <td className="px-4 py-3 text-center">
                        {k.punya_akun ? (
                          <span title="Punya akun login" className="inline-flex text-blue-500">
                            <KeyRound size={16} />
                          </span>
                        ) : (
                          <span className="text-gray-300">-</span>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {baris.length === 0 && !loading && (
            <div className="flex flex-col items-center gap-2 px-4 py-16 text-center text-gray-500">
              <Users size={32} className="text-gray-300" />
              {adaFilter ? (
                <>
                  <p>Tidak ada karyawan yang cocok dengan filter.</p>
                  <button
                    type="button"
                    onClick={resetFilter}
                    className="text-sm font-medium text-blue-600 transition hover:underline"
                  >
                    Reset filter
                  </button>
                </>
              ) : (
                <p>Belum ada karyawan.</p>
              )}
            </div>
          )}

          {total > 0 && (
            <div
              className="flex flex-col gap-3 border-t border-gray-200 px-4 py-3 text-sm
                text-gray-600 md:flex-row md:items-center md:justify-between"
            >
              <div className="flex items-center gap-3">
                <span>
                  Menampilkan {dari}–{sampai} dari {total}
                </span>
                <select
                  value={perPage}
                  onChange={(e) => {
                    setPerPage(Number(e.target.value));
                    setPage(1);
                  }}
                  className={`${inputCls} py-1`}
                >
                  {[10, 20, 50, 100].map((n) => (
                    <option key={n} value={n}>
                      {n} per halaman
                    </option>
                  ))}
                </select>
              </div>

              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => setPage((p) => Math.max(1, p - 1))}
                  disabled={page <= 1 || loading}
                  className="inline-flex items-center gap-1 rounded-xl border border-gray-300 px-3
                    py-1.5 transition hover:bg-gray-100 disabled:cursor-not-allowed
                    disabled:opacity-40"
                >
                  <ChevronLeft size={16} />
                  <span>Sebelumnya</span>
                </button>

                <span className="px-2">
                  Halaman {page} dari {halamanTerakhir}
                </span>

                <button
                  type="button"
                  onClick={() => setPage((p) => Math.min(halamanTerakhir, p + 1))}
                  disabled={page >= halamanTerakhir || loading}
                  className="inline-flex items-center gap-1 rounded-xl border border-gray-300 px-3
                    py-1.5 transition hover:bg-gray-100 disabled:cursor-not-allowed
                    disabled:opacity-40"
                >
                  <span>Berikutnya</span>
                  <ChevronRight size={16} />
                </button>
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
