"use client";

import { getRiwayatAtasan, type DetailKaryawan } from "@/service/hrd/karyawanDetailService";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { useMuat } from "./useMuat";
import { BadgeKecil, BadgePeriode, GridMedan, Kartu, Medan } from "./komponenDetail";

export default function TabRingkasan({ detail }: { detail: DetailKaryawan }) {
  const u = detail.umum;
  const atasan = useMuat(
    () => getRiwayatAtasan(u.kd_karyawan),
    u.kd_karyawan,
    "Atasan gagal dimuat",
  );

  const hariIni = todayLocal();
  const atasanKini = atasan.data?.data.find(
    (a) =>
      a.dibatalkan === "TIDAK" &&
      a.tgl_mulai <= hariIni &&
      (a.tgl_selesai === null || a.tgl_selesai >= hariIni),
  );

  const statusKontrak = !u.tgl_mulai_kontrak
    ? null
    : u.tgl_mulai_kontrak > hariIni
      ? "AKAN_DATANG"
      : u.tgl_akhir_kontrak && u.tgl_akhir_kontrak < hariIni
        ? "BERAKHIR"
        : "BERJALAN";

  return (
    <div className="space-y-6">
      <Kartu judul="Penempatan saat ini">
        <GridMedan>
          <Medan label="Perusahaan">{u.perusahaan}</Medan>
          <Medan label="Divisi">{u.divisi}</Medan>
          <Medan label="Departemen">{u.departemen}</Medan>
          <Medan label="Jabatan">{u.jabatan}</Medan>
          <Medan label="Atasan">
            {atasan.memuat
              ? "Memuat..."
              : atasanKini?.atasan
                ? `${atasanKini.atasan.nama_lengkap} (${atasanKini.atasan.nomor_induk})`
                : (u.atasan ?? null)}
          </Medan>
        </GridMedan>
      </Kartu>

      <Kartu judul="Kontrak terbaru">
        <GridMedan>
          <Medan label="Jenis kontrak">{u.jenis_kontrak}</Medan>
          <Medan label="Mulai kontrak">
            {u.tgl_mulai_kontrak ? formatTanggal(u.tgl_mulai_kontrak) : null}
          </Medan>
          <Medan label="Berakhir">
            {u.tgl_akhir_kontrak ? formatTanggal(u.tgl_akhir_kontrak) : "Tanpa batas akhir"}
          </Medan>
          <Medan label="Status">{statusKontrak && <BadgePeriode status={statusKontrak} />}</Medan>
          <Medan label="Tanggal masuk pertama">
            {u.tgl_masuk_pertama ? formatTanggal(u.tgl_masuk_pertama) : null}
          </Medan>
        </GridMedan>
      </Kartu>

      <Kartu judul="Kontak & akun">
        <GridMedan>
          <Medan label="No. HP">{u.no_hp}</Medan>
          <Medan label="Email pribadi">{detail.profil?.email_pribadi}</Medan>
          <Medan label="Akun login">
            {u.punya_akun ? (
              <BadgeKecil cls="bg-blue-100 text-blue-700">Punya akun</BadgeKecil>
            ) : (
              <BadgeKecil>Belum punya akun</BadgeKecil>
            )}
          </Medan>
        </GridMedan>
        {u.keterangan && (
          <div className="mt-4 border-t border-gray-100 pt-4">
            <Medan label="Keterangan">{u.keterangan}</Medan>
          </div>
        )}
      </Kartu>
    </div>
  );
}
