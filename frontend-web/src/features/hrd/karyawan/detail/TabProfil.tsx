"use client";

import type { ReactNode } from "react";
import {
  getAlamat,
  getIdentitas,
  getKeluarga,
  getPendidikan,
  getPengalaman,
  getRekening,
  type DetailKaryawan,
} from "@/service/hrd/karyawanDetailService";
import { formatTanggal } from "@/src/lib/format";
import { useMuat } from "./useMuat";
import {
  BadgeKecil,
  GridMedan,
  Kartu,
  Kosong,
  Medan,
  PanelGalat,
  PanelMemuat,
  kapital,
  tdTabel,
  thTabel,
} from "./komponenDetail";

/** Kartu yang memuat datanya sendiri, sehingga satu bagian yang gagal tidak merusak bagian lain. */
function BagianMuat<T>({
  judul,
  kd,
  ambil,
  kosong,
  render,
}: {
  judul: string;
  kd: string;
  ambil: (kd: string) => Promise<{ data: T[] }>;
  kosong: string;
  render: (baris: T[]) => ReactNode;
}) {
  const m = useMuat(() => ambil(kd), kd, `${judul} gagal dimuat`);

  return (
    <Kartu judul={judul}>
      {m.memuat ? (
        <PanelMemuat />
      ) : m.galat ? (
        <PanelGalat pesan={m.galat} onUlang={m.muatUlang} />
      ) : !m.data || m.data.data.length === 0 ? (
        <Kosong teks={kosong} />
      ) : (
        render(m.data.data)
      )}
    </Kartu>
  );
}

const JK: Record<string, string> = { L: "Laki-laki", P: "Perempuan" };

function KartuIdentitas({ kd }: { kd: string }) {
  const m = useMuat(() => getIdentitas(kd), kd, "Identitas gagal dimuat");
  const i = m.data?.data;

  return (
    <Kartu judul="Identitas">
      {m.memuat ? (
        <PanelMemuat />
      ) : m.galat ? (
        <PanelGalat pesan={m.galat} onUlang={m.muatUlang} />
      ) : (
        <>
          <GridMedan>
            <Medan label="No. KTP">{i?.no_ktp}</Medan>
            <Medan label="No. KK">{i?.no_kk}</Medan>
            <Medan label="NPWP">{i?.no_npwp}</Medan>
            <Medan label="BPJS Kesehatan">{i?.no_bpjs_kesehatan}</Medan>
            <Medan label="BPJS Ketenagakerjaan">{i?.no_bpjs_ketenagakerjaan}</Medan>
            <Medan label="Paspor">{i?.no_paspor}</Medan>
            <Medan label="Masa berlaku paspor">
              {i?.masa_berlaku_paspor ? formatTanggal(i.masa_berlaku_paspor) : null}
            </Medan>
          </GridMedan>
          <p className="mt-4 text-xs text-gray-400">
            Nomor identitas disamarkan; hanya digit terakhir yang tampil.
          </p>
        </>
      )}
    </Kartu>
  );
}

export default function TabProfil({ detail }: { detail: DetailKaryawan }) {
  const kd = detail.umum.kd_karyawan;
  const p = detail.profil;
  const u = detail.umum;

  return (
    <div className="space-y-6">
      <Kartu judul="Data diri">
        <GridMedan>
          <Medan label="Nama lengkap">{u.nama_lengkap}</Medan>
          <Medan label="Gelar">
            {[u.gelar_depan, u.gelar_belakang].filter(Boolean).length > 0
              ? `${u.gelar_depan ?? "-"} / ${u.gelar_belakang ?? "-"}`
              : null}
          </Medan>
          <Medan label="Nama panggilan">{u.nama_panggilan}</Medan>
          <Medan label="Jenis kelamin">{p?.jenis_kelamin ? JK[p.jenis_kelamin] : null}</Medan>
          <Medan label="Tempat lahir">{p?.tempat_lahir}</Medan>
          <Medan label="Tanggal lahir">{p?.tgl_lahir ? formatTanggal(p.tgl_lahir) : null}</Medan>
          <Medan label="Agama">{kapital(p?.agama)}</Medan>
          <Medan label="Status pernikahan">{kapital(p?.status_pernikahan)}</Medan>
          <Medan label="Golongan darah">{p?.golongan_darah}</Medan>
          <Medan label="Kewarganegaraan">{p?.kewarganegaraan}</Medan>
          <Medan label="Email pribadi">{p?.email_pribadi}</Medan>
        </GridMedan>
      </Kartu>

      <KartuIdentitas kd={kd} />

      <BagianMuat
        judul="Alamat"
        kd={kd}
        ambil={getAlamat}
        kosong="Belum ada alamat"
        render={(baris) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((a) => (
              <li key={a.kd_alamat} className="py-3 first:pt-0 last:pb-0">
                <BadgeKecil cls="bg-blue-100 text-blue-700">{kapital(a.jenis)}</BadgeKecil>
                <p className="mt-1.5 text-sm text-gray-800">
                  {a.alamat}
                  {a.rt || a.rw ? `, RT ${a.rt ?? "-"}/RW ${a.rw ?? "-"}` : ""}
                </p>
                <p className="text-xs text-gray-500">
                  {[
                    a.desa_nama,
                    a.kecamatan_nama,
                    a.kabupaten_kota_nama,
                    a.provinsi_nama,
                    a.kode_pos,
                  ]
                    .filter(Boolean)
                    .join(", ")}
                </p>
              </li>
            ))}
          </ul>
        )}
      />

      <BagianMuat
        judul="Keluarga"
        kd={kd}
        ambil={getKeluarga}
        kosong="Belum ada data keluarga"
        render={(baris) => (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[640px]">
              <thead>
                <tr>
                  <th className={thTabel}>Nama</th>
                  <th className={thTabel}>Hubungan</th>
                  <th className={thTabel}>Lahir</th>
                  <th className={thTabel}>Pekerjaan</th>
                  <th className={thTabel}>No. HP</th>
                  <th className={thTabel}>Keterangan</th>
                </tr>
              </thead>
              <tbody>
                {baris.map((k) => (
                  <tr key={k.kd_keluarga}>
                    <td className={tdTabel}>
                      {k.nama}
                      {k.karyawan_terkait_nama && (
                        <div className="text-xs text-gray-400">
                          Karyawan: {k.karyawan_terkait_nama}
                        </div>
                      )}
                    </td>
                    <td className={tdTabel}>{k.hubungan_nama ?? "-"}</td>
                    <td className={tdTabel}>
                      {[k.tempat_lahir, k.tgl_lahir ? formatTanggal(k.tgl_lahir) : null]
                        .filter(Boolean)
                        .join(", ") || "-"}
                    </td>
                    <td className={tdTabel}>{k.pekerjaan_nama ?? "-"}</td>
                    <td className={tdTabel}>{k.no_hp ?? "-"}</td>
                    <td className={tdTabel}>
                      <div className="flex flex-wrap gap-1">
                        {k.tanggungan === "YA" && (
                          <BadgeKecil cls="bg-amber-100 text-amber-700">Tanggungan</BadgeKecil>
                        )}
                        {k.kontak_darurat === "YA" && (
                          <BadgeKecil cls="bg-red-100 text-red-700">Kontak darurat</BadgeKecil>
                        )}
                        {k.tanggungan !== "YA" && k.kontak_darurat !== "YA" && (
                          <span className="text-gray-400">-</span>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      />

      <BagianMuat
        judul="Rekening"
        kd={kd}
        ambil={getRekening}
        kosong="Belum ada rekening"
        render={(baris) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((r) => (
              <li
                key={r.kd_rekening}
                className="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0
                  last:pb-0"
              >
                <div>
                  <p className="text-sm font-medium text-gray-800">
                    {r.bank_nama ?? "-"} · <span className="font-mono">{r.no_rekening_samar}</span>
                  </p>
                  <p className="text-xs text-gray-500">
                    a.n. {r.atas_nama}
                    {r.cabang_bank ? ` · ${r.cabang_bank}` : ""}
                  </p>
                </div>
                {r.utama === "YA" && (
                  <BadgeKecil cls="bg-green-100 text-green-700">Utama</BadgeKecil>
                )}
              </li>
            ))}
          </ul>
        )}
      />

      <BagianMuat
        judul="Pendidikan"
        kd={kd}
        ambil={getPendidikan}
        kosong="Belum ada data pendidikan"
        render={(baris) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((d) => (
              <li key={d.kd_pendidikan} className="py-3 first:pt-0 last:pb-0">
                <p className="text-sm font-medium text-gray-800">
                  {d.jenjang_nama ?? "-"} · {d.nama_institusi}
                </p>
                <p className="text-xs text-gray-500">
                  {[
                    d.jurusan,
                    d.tahun_masuk || d.tahun_lulus
                      ? `${d.tahun_masuk ?? "?"} - ${d.tahun_lulus ?? "?"}`
                      : null,
                    d.nilai_akhir ? `Nilai ${d.nilai_akhir}` : null,
                  ]
                    .filter(Boolean)
                    .join(" · ")}
                </p>
              </li>
            ))}
          </ul>
        )}
      />

      <BagianMuat
        judul="Pengalaman kerja"
        kd={kd}
        ambil={getPengalaman}
        kosong="Belum ada pengalaman kerja"
        render={(baris) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((x) => (
              <li key={x.kd_pengalaman} className="py-3 first:pt-0 last:pb-0">
                <p className="text-sm font-medium text-gray-800">
                  {x.nama_perusahaan}
                  {x.jabatan ? ` · ${x.jabatan}` : ""}
                </p>
                <p className="text-xs text-gray-500">
                  {formatTanggal(x.tgl_mulai)} -{" "}
                  {x.tgl_selesai ? formatTanggal(x.tgl_selesai) : "sekarang"}
                </p>
                {x.alasan_keluar && (
                  <p className="mt-1 text-xs text-gray-500">Alasan keluar: {x.alasan_keluar}</p>
                )}
              </li>
            ))}
          </ul>
        )}
      />
    </div>
  );
}
