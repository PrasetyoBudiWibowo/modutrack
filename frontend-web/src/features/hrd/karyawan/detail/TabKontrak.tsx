"use client";

import { getRiwayatKontrak, getRiwayatStatusKerja } from "@/service/hrd/karyawanDetailService";
import { formatTanggal } from "@/src/lib/format";
import { useMuat } from "./useMuat";
import {
  BadgeKecil,
  BadgePeriode,
  Kartu,
  Kosong,
  PanelGalat,
  PanelMemuat,
  STATUS_KERJA,
  kapital,
  tdTabel,
  thTabel,
} from "./komponenDetail";

const periode = (mulai: string | null, selesai: string | null) =>
  `${mulai ? formatTanggal(mulai) : "-"} - ${selesai ? formatTanggal(selesai) : "tanpa batas akhir"}`;

export default function TabKontrak({ kd }: { kd: string }) {
  const kontrak = useMuat(() => getRiwayatKontrak(kd), kd, "Riwayat kontrak gagal dimuat");
  const status = useMuat(() => getRiwayatStatusKerja(kd), kd, "Riwayat status kerja gagal dimuat");

  return (
    <div className="space-y-6">
      <Kartu judul="Riwayat kontrak">
        {kontrak.memuat ? (
          <PanelMemuat />
        ) : kontrak.galat ? (
          <PanelGalat pesan={kontrak.galat} onUlang={kontrak.muatUlang} />
        ) : !kontrak.data || kontrak.data.data.length === 0 ? (
          <Kosong teks="Belum ada kontrak" />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[760px]">
              <thead>
                <tr>
                  <th className={thTabel}>Jenis</th>
                  <th className={thTabel}>Periode</th>
                  <th className={thTabel}>Perusahaan</th>
                  <th className={thTabel}>No. kontrak</th>
                  <th className={thTabel}>Status</th>
                </tr>
              </thead>
              <tbody>
                {kontrak.data.data.map((k) => (
                  <tr key={k.kd_kontrak}>
                    <td className={tdTabel}>
                      <div className="font-medium text-gray-800">{k.jenis?.nama ?? "-"}</div>
                      {(k.perpanjangan_ke ?? 0) > 0 && (
                        <div className="text-xs text-gray-400">
                          Perpanjangan ke-{k.perpanjangan_ke}
                        </div>
                      )}
                    </td>
                    <td className={tdTabel}>
                      {periode(k.tgl_mulai ?? k.tgl_efektif, k.tgl_selesai)}
                      {k.sebab_berakhir && (
                        <div className="text-xs text-gray-400">
                          Berakhir: {kapital(k.sebab_berakhir)}
                          {k.alasan_berakhir ? ` - ${k.alasan_berakhir}` : ""}
                        </div>
                      )}
                    </td>
                    <td className={tdTabel}>{k.perusahaan?.nama ?? "-"}</td>
                    <td className={tdTabel}>{k.nomor_kontrak ?? "-"}</td>
                    <td className={tdTabel}>
                      <BadgePeriode status={k.status_tampil} />
                      {k.dibatalkan === "YA" && k.alasan_batal && (
                        <div className="mt-1 text-xs text-gray-400">{k.alasan_batal}</div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Kartu>

      <Kartu judul="Riwayat status kerja">
        {status.memuat ? (
          <PanelMemuat />
        ) : status.galat ? (
          <PanelGalat pesan={status.galat} onUlang={status.muatUlang} />
        ) : !status.data || status.data.data.length === 0 ? (
          <Kosong teks="Belum ada riwayat status kerja" />
        ) : (
          <ul className="divide-y divide-gray-100">
            {status.data.data.map((s) => (
              <li
                key={s.kd_status_kerja}
                className="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0
                  last:pb-0"
              >
                <div>
                  <div className="flex flex-wrap items-center gap-2">
                    <BadgeKecil cls={STATUS_KERJA[s.status_kerja].cls}>
                      {STATUS_KERJA[s.status_kerja].label}
                    </BadgeKecil>
                    <span className="text-sm text-gray-700">
                      {periode(s.tgl_mulai, s.tgl_selesai)}
                    </span>
                  </div>
                  {(s.alasan_keluar || s.catatan || s.nomor_surat) && (
                    <p className="mt-1 text-xs text-gray-500">
                      {[
                        s.alasan_keluar?.nama,
                        s.nomor_surat ? `Surat ${s.nomor_surat}` : null,
                        s.catatan,
                      ]
                        .filter(Boolean)
                        .join(" · ")}
                    </p>
                  )}
                </div>
                <BadgePeriode status={s.status_tampil} />
              </li>
            ))}
          </ul>
        )}
      </Kartu>
    </div>
  );
}
