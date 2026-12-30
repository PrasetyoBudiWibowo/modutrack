"use client";

import { urlHalaman } from "@/src/lib/rute";
import { useEffect, useState } from "react";
import Link from "next/link";
import { RefreshCw, Users } from "lucide-react";
import {
  getMasukDashboardHrd,
  getRingkasanDashboardHrd,
  type MasukPerBulan,
  type OpsiPerusahaan,
  type RingkasanDashboardHrd,
} from "@/service/hrd/dashboardHrdService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import KartuDashboard from "./KartuDashboard";
import { BatangBulanan, BatangMendatar, Donat, warnaKelamin, warnaPalet } from "./GrafikHrd";

const kelasPilihan =
  "rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 outline-none focus:border-blue-400";

function LencanaSisa({ hari }: { hari: number }) {
  if (hari < 0) {
    return (
      <span
        className="shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700"
      >
        Sudah berakhir
      </span>
    );
  }

  return (
    <span
      className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ${
        hari <= 30 ? "bg-amber-100 text-amber-800" : "bg-gray-100 text-gray-600"
      }`}
    >
      {hari === 0 ? "Hari ini" : `${hari} hari lagi`}
    </span>
  );
}

type Hasil<T> = { kunci: string; data?: T; galat?: string };

export default function HrdDashboard() {
  const [kdPerusahaan, setKdPerusahaan] = useState("");
  const [tahun, setTahun] = useState<number | undefined>(undefined);
  const [ulang, setUlang] = useState(0);
  const [opsi, setOpsi] = useState<OpsiPerusahaan[]>([]);

  const [hasilRingkasan, setHasilRingkasan] = useState<Hasil<RingkasanDashboardHrd> | null>(null);
  const [hasilMasuk, setHasilMasuk] = useState<Hasil<MasukPerBulan> | null>(null);

  const kunciRingkasan = `${kdPerusahaan}|${ulang}`;
  const kunciMasuk = `${kdPerusahaan}|${tahun ?? ""}|${ulang}`;

  useEffect(() => {
    let batal = false;

    getRingkasanDashboardHrd(kdPerusahaan || undefined)
      .then((r) => {
        if (batal) return;
        setHasilRingkasan({ kunci: kunciRingkasan, data: r.data });
        setOpsi((lama) => (lama.length ? lama : r.data.opsi_perusahaan));
      })
      .catch((e) => {
        if (!batal) {
          setHasilRingkasan((lama) => ({
            kunci: kunciRingkasan,
            data: lama?.data,
            galat: getErrorMessage(e),
          }));
        }
      });

    return () => {
      batal = true;
    };
  }, [kdPerusahaan, kunciRingkasan]);

  useEffect(() => {
    let batal = false;

    getMasukDashboardHrd(kdPerusahaan || undefined, tahun)
      .then((r) => {
        if (!batal) setHasilMasuk({ kunci: kunciMasuk, data: r.data });
      })
      .catch((e) => {
        if (!batal) {
          setHasilMasuk((lama) => ({
            kunci: kunciMasuk,
            data: lama?.data,
            galat: getErrorMessage(e),
          }));
        }
      });

    return () => {
      batal = true;
    };
  }, [kdPerusahaan, tahun, kunciMasuk]);

  const ringkasan = hasilRingkasan?.data ?? null;
  const masuk = hasilMasuk?.data ?? null;
  const galat = hasilRingkasan?.galat;
  const galatMasuk = hasilMasuk?.galat;
  const memuat = hasilRingkasan?.kunci !== kunciRingkasan;
  const memuatMasuk = hasilMasuk?.kunci !== kunciMasuk;

  const kontrak = ringkasan?.kontrak_berakhir;

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Beranda HRD</h1>
          <p className="mt-1 text-sm text-gray-500">
            Kondisi karyawan saat ini. Yang dihitung hanya karyawan yang masih bekerja.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          {ringkasan && (
            <span
              className="inline-flex items-center gap-2 rounded-xl bg-blue-50 px-3 py-2 text-sm
                font-medium text-blue-700"
            >
              <Users size={16} />
              {ringkasan.total.toLocaleString("id-ID")} karyawan
            </span>
          )}

          <select
            value={kdPerusahaan}
            onChange={(e) => setKdPerusahaan(e.target.value)}
            className={kelasPilihan}
            aria-label="Filter perusahaan"
          >
            <option value="">Semua perusahaan</option>
            {opsi.map((p) => (
              <option key={p.kd_perusahaan} value={p.kd_perusahaan}>
                {p.nama}
              </option>
            ))}
          </select>

          <button
            onClick={() => setUlang((n) => n + 1)}
            title="Muat ulang"
            className="rounded-xl border border-gray-300 p-2 text-gray-600 transition
              hover:bg-gray-100"
          >
            <RefreshCw size={16} />
          </button>
        </div>
      </div>

      {galat && (
        <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
          Dashboard gagal dimuat: {galat}
        </div>
      )}

      <div
        className={`grid items-start gap-4 transition xl:grid-cols-3 ${
          memuat && ringkasan ? "opacity-60" : ""
        }`}
      >
        <KartuDashboard
          judul="Karyawan per perusahaan"
          memuat={!ringkasan}
          kosong={!!ringkasan && ringkasan.per_perusahaan.length === 0}
          className="xl:col-span-2"
        >
          {ringkasan && (
            <BatangMendatar
              data={ringkasan.per_perusahaan.map((p) => ({
                nama: p.nama,
                jumlah: p.jumlah,
              }))}
            />
          )}
        </KartuDashboard>

        <KartuDashboard
          judul="Perbandingan jenis kelamin"
          memuat={!ringkasan}
          kosong={!!ringkasan && ringkasan.total === 0}
        >
          {ringkasan && <Donat data={ringkasan.jenis_kelamin} warna={warnaKelamin} />}
        </KartuDashboard>

        <KartuDashboard
          judul="Karyawan per divisi"
          keterangan="Divisi dari penempatan utama. Sepuluh divisi terbesar ditampilkan."
          memuat={!ringkasan}
          kosong={!!ringkasan && ringkasan.per_divisi.length === 0}
          className="xl:col-span-2"
        >
          {ringkasan && <BatangMendatar data={ringkasan.per_divisi} warna="#14b8a6" />}
        </KartuDashboard>

        <KartuDashboard
          judul="Komposisi jenis kontrak"
          memuat={!ringkasan}
          kosong={!!ringkasan && ringkasan.total === 0}
        >
          {ringkasan && <Donat data={ringkasan.jenis_kontrak} warna={warnaPalet} />}
        </KartuDashboard>

        <KartuDashboard
          judul="Karyawan masuk per bulan"
          keterangan={
            masuk
              ? `${masuk.total.toLocaleString("id-ID")} karyawan masuk pada ${masuk.tahun}, menurut tanggal masuk pertama`
              : undefined
          }
          aksi={
            <select
              value={tahun ?? masuk?.tahun ?? ""}
              onChange={(e) => setTahun(Number(e.target.value))}
              className={kelasPilihan}
              aria-label="Tahun"
              disabled={!masuk}
            >
              {(masuk?.tahun_tersedia ?? []).map((t) => (
                <option key={t} value={t}>
                  {t}
                </option>
              ))}
            </select>
          }
          memuat={!masuk}
          className="xl:col-span-2"
        >
          {galatMasuk ? (
            <p className="py-10 text-center text-sm text-red-600">{galatMasuk}</p>
          ) : (
            masuk && (
              <div className={memuatMasuk ? "opacity-50 transition" : "transition"}>
                <BatangBulanan data={masuk.bulan} />
              </div>
            )
          )}
        </KartuDashboard>

        <KartuDashboard
          judul="Kontrak segera berakhir"
          keterangan={
            kontrak
              ? `Sudah berakhir atau berakhir dalam ${kontrak.hari} hari. Total ${kontrak.jumlah} karyawan.`
              : undefined
          }
          memuat={!ringkasan}
          kosong={!!kontrak && kontrak.daftar.length === 0}
          pesanKosong="Tidak ada kontrak yang perlu ditindaklanjuti"
        >
          {kontrak && (
            <>
              <ul className="divide-y divide-gray-100">
                {kontrak.daftar.map((k) => (
                  <li key={k.kd_karyawan} className="flex items-center justify-between gap-3 py-2">
                    <div className="min-w-0">
                      <p className="truncate text-sm font-medium text-gray-800">{k.nama_lengkap}</p>
                      <p className="truncate text-xs text-gray-500">
                        {[k.perusahaan, k.jenis_kontrak].filter(Boolean).join(" · ")} ·{" "}
                        {formatTanggal(k.tgl_akhir_kontrak)}
                      </p>
                    </div>
                    <LencanaSisa hari={k.sisa_hari} />
                  </li>
                ))}
              </ul>

              {kontrak.jumlah > kontrak.daftar.length && (
                <p className="mt-2 text-xs text-gray-500">
                  dan {kontrak.jumlah - kontrak.daftar.length} karyawan lainnya.
                </p>
              )}

              <Link
                href={urlHalaman("hrd", "karyawan")}
                className="mt-3 inline-block text-sm font-medium text-blue-600 hover:underline"
              >
                Buka daftar karyawan
              </Link>
            </>
          )}
        </KartuDashboard>
      </div>
    </div>
  );
}
