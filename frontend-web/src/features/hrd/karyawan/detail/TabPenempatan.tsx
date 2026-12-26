"use client";

import { getRiwayatAtasan, getRiwayatPenempatan } from "@/service/hrd/karyawanDetailService";
import { formatTanggal } from "@/src/lib/format";
import { useMuat } from "./useMuat";
import {
  BadgeKecil,
  BadgePeriode,
  Kartu,
  Kosong,
  PanelGalat,
  PanelMemuat,
  kapital,
  tdTabel,
  thTabel,
} from "./komponenDetail";

const periode = (mulai: string, selesai: string | null) =>
  `${formatTanggal(mulai)} - ${selesai ? formatTanggal(selesai) : "sekarang"}`;

export default function TabPenempatan({ kd }: { kd: string }) {
  const penempatan = useMuat(() => getRiwayatPenempatan(kd), kd, "Riwayat penempatan gagal dimuat");
  const atasan = useMuat(() => getRiwayatAtasan(kd), kd, "Riwayat atasan gagal dimuat");

  return (
    <div className="space-y-6">
      <Kartu judul="Riwayat penempatan">
        {penempatan.memuat ? (
          <PanelMemuat />
        ) : penempatan.galat ? (
          <PanelGalat pesan={penempatan.galat} onUlang={penempatan.muatUlang} />
        ) : !penempatan.data || penempatan.data.data.length === 0 ? (
          <Kosong teks="Belum ada penempatan" />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[760px]">
              <thead>
                <tr>
                  <th className={thTabel}>Penempatan</th>
                  <th className={thTabel}>Periode</th>
                  <th className={thTabel}>Jenis</th>
                  <th className={thTabel}>SK</th>
                  <th className={thTabel}>Status</th>
                </tr>
              </thead>
              <tbody>
                {penempatan.data.data.map((p) => (
                  <tr key={p.kd_penempatan}>
                    <td className={tdTabel}>
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="font-medium text-gray-800">
                          {p.jabatan?.nama_jabatan ?? p.perusahaan?.nama ?? "-"}
                        </span>
                        <BadgeKecil
                          cls={
                            p.sifat === "UTAMA"
                              ? "bg-blue-100 text-blue-700"
                              : "bg-purple-100 text-purple-700"
                          }
                        >
                          {p.sifat === "UTAMA" ? "Utama" : "Tambahan"}
                        </BadgeKecil>
                      </div>
                      <div className="text-xs text-gray-500">
                        {[p.perusahaan?.nama, p.divisi?.nama_divisi, p.departemen?.nama_departemen]
                          .filter(Boolean)
                          .join(" › ")}
                      </div>
                    </td>
                    <td className={tdTabel}>{periode(p.tgl_mulai, p.tgl_selesai)}</td>
                    <td className={tdTabel}>
                      {p.jenis?.nama ?? "-"}
                      {p.alasan && <div className="text-xs text-gray-400">{p.alasan}</div>}
                    </td>
                    <td className={tdTabel}>
                      {p.nomor_sk ?? "-"}
                      {p.tgl_sk && (
                        <div className="text-xs text-gray-400">{formatTanggal(p.tgl_sk)}</div>
                      )}
                    </td>
                    <td className={tdTabel}>
                      <BadgePeriode status={p.status_tampil} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Kartu>

      <Kartu judul="Riwayat atasan">
        {atasan.memuat ? (
          <PanelMemuat />
        ) : atasan.galat ? (
          <PanelGalat pesan={atasan.galat} onUlang={atasan.muatUlang} />
        ) : !atasan.data || atasan.data.data.length === 0 ? (
          <Kosong teks="Belum ada atasan tercatat" />
        ) : (
          <ul className="divide-y divide-gray-100">
            {atasan.data.data.map((a) => (
              <li
                key={a.kd_karyawan_atasan}
                className="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0
                  last:pb-0"
              >
                <div>
                  <p className="text-sm font-medium text-gray-800">
                    {a.atasan ? `${a.atasan.nama_lengkap} (${a.atasan.nomor_induk})` : "-"}
                  </p>
                  <p className="text-xs text-gray-500">
                    {periode(a.tgl_mulai, a.tgl_selesai)} · {kapital(a.sumber)}
                    {a.alasan ? ` · ${a.alasan}` : ""}
                  </p>
                </div>
                {a.dibatalkan === "YA" && <BadgePeriode status="DIBATALKAN" />}
              </li>
            ))}
          </ul>
        )}
      </Kartu>
    </div>
  );
}
