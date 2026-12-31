"use client";

import { useState, type ReactNode } from "react";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";
import { toast } from "sonner";
import {
  getAlamat,
  getIdentitas,
  getKeluarga,
  getPendidikan,
  getPengalaman,
  getRekening,
  type AlamatBaris,
  type DetailKaryawan,
  type KeluargaBaris,
  type PendidikanBaris,
  type PengalamanBaris,
  type RekeningBaris,
} from "@/service/hrd/karyawanDetailService";
import { hapusRincian, type BagianRincian } from "@/service/hrd/karyawanRincianService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import DialogDataDiri from "./DialogDataDiri";
import DialogIdentitas from "./DialogIdentitas";
import DialogRincian, { type KonteksRincian } from "./DialogRincian";
import type { Isian } from "./FormRincian";
import { useMuat } from "./useMuat";
import { mintaAlasan } from "./komponenPenempatan";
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

const tombolKecil =
  "rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 " +
  "transition hover:bg-yellow-100 disabled:cursor-not-allowed disabled:opacity-50";
const tombolKecilMerah =
  "rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-medium text-red-600 " +
  "transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50";
const tombolHeader =
  "rounded-xl border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 " +
  "transition hover:bg-yellow-100 disabled:cursor-not-allowed disabled:opacity-50";

const JK: Record<string, string> = { L: "Laki-laki", P: "Perempuan" };

/** Baris dari server menjadi isian form (semua teks). Tanggal tetap berbentuk TTTT-BB-HH. */
const keIsian = (b: object): Isian => {
  const hasil: Isian = {};

  for (const [k, v] of Object.entries(b)) {
    if (v === null || v === undefined) hasil[k] = "";
    else if (typeof v === "string" && /^\d{4}-\d{2}-\d{2}/.test(v)) hasil[k] = v.slice(0, 10);
    else hasil[k] = String(v);
  }

  return hasil;
};

type Dialog<T> = { baris: T | null };

/**
 * Satu kartu data berulang (alamat, keluarga, rekening, pendidikan, pengalaman).
 * Memuat datanya sendiri, sehingga satu bagian yang gagal tidak merusak bagian lain.
 */
function KartuRincian<T extends object>({
  judul,
  bagian,
  kd,
  ambil,
  kosong,
  labelTambah,
  nama,
  kunci,
  konteks,
  render,
}: {
  judul: string;
  bagian: BagianRincian;
  kd: string;
  ambil: (kd: string) => Promise<{ data: T[] }>;
  kosong: string;
  labelTambah: string;
  nama: string;
  kunci: (b: T) => string;
  konteks: (semua: T[], terpilih: T | null) => KonteksRincian;
  render: (baris: T[], aksi: (b: T) => ReactNode) => ReactNode;
}) {
  const m = useMuat(() => ambil(kd), kd, `${judul} gagal dimuat`);
  const izin = useIzinHalaman();
  const [dialog, setDialog] = useState<Dialog<T> | null>(null);
  const [sibuk, setSibuk] = useState<string | null>(null);

  const daftar = m.data?.data ?? [];
  const siap = !m.memuat && !m.galat;

  const hapus = async (b: T) => {
    const alasan = await mintaAlasan({
      title: `Hapus ${nama}?`,
      text: "Data disembunyikan dari daftar, tetapi tetap tercatat di Riwayat perubahan.",
      tombol: "Ya, hapus",
    });

    if (alasan === null) return;

    setSibuk(kunci(b));

    try {
      await hapusRincian(bagian, kunci(b), alasan);
      toast.success("Data dihapus");
      m.muatUlang();
    } catch (error) {
      toast.error(getErrorMessage(error, "Data gagal dihapus"));
    } finally {
      setSibuk(null);
    }
  };

  const aksi = (b: T): ReactNode => (
    <div className="flex shrink-0 gap-2">
      {izin.edit && (
<button type="button" className={tombolKecil} onClick={() => setDialog({ baris: b })}>
        Ubah
      </button>
)}
      {izin.hapus && (
<button
        type="button"
        className={tombolKecilMerah}
        disabled={sibuk === kunci(b)}
        onClick={() => void hapus(b)}
      >
        Hapus
      </button>
)}
    </div>
  );

  return (
    <>
      <Kartu
        judul={judul}
        aksi={izin.insert ? (

          <button
            type="button"
            className={tombolHeader}
            disabled={!siap}
            onClick={() => setDialog({ baris: null })}
          >
            + {labelTambah}
          </button>
) : undefined
        }
      >
        {m.memuat ? (
          <PanelMemuat />
        ) : m.galat ? (
          <PanelGalat pesan={m.galat} onUlang={m.muatUlang} />
        ) : daftar.length === 0 ? (
          <div className="text-center">
            <Kosong teks={kosong} />
            {izin.insert && (
<button
              type="button"
              className={tombolHeader}
              onClick={() => setDialog({ baris: null })}
            >
              + {labelTambah}
            </button>
)}
          </div>
        ) : (
          render(daftar, aksi)
        )}
      </Kartu>

      {dialog && (
        <DialogRincian
          bagian={bagian}
          kd={kd}
          kdBaris={dialog.baris ? kunci(dialog.baris) : undefined}
          awal={dialog.baris ? keIsian(dialog.baris) : undefined}
          konteks={konteks(daftar, dialog.baris)}
          onTutup={() => setDialog(null)}
          onSelesai={() => {
            setDialog(null);
            m.muatUlang();
          }}
        />
      )}
    </>
  );
}

const konteksKosong = (): KonteksRincian => ({
  jenisAlamat: [],
  alamatKtp: null,
  jumlahRekening: 0,
  noRekeningSamar: null,
});

function KartuIdentitas({ kd }: { kd: string }) {
  const m = useMuat(() => getIdentitas(kd), kd, "Identitas gagal dimuat");
  const izin = useIzinHalaman();
  const [buka, setBuka] = useState(false);
  const i = m.data?.data;

  return (
    <>
      <Kartu
        judul="Identitas"
        aksi={izin.edit ? (

          <button
            type="button"
            className={tombolHeader}
            disabled={m.memuat || Boolean(m.galat)}
            onClick={() => setBuka(true)}
          >
            Ubah
          </button>
) : undefined
        }
      >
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

      {buka && (
        <DialogIdentitas
          kd={kd}
          identitas={i ?? null}
          onTutup={() => setBuka(false)}
          onSelesai={() => {
            setBuka(false);
            m.muatUlang();
          }}
        />
      )}
    </>
  );
}

export default function TabProfil({
  detail,
  onUbah,
}: {
  detail: DetailKaryawan;
  /** Memuat ulang seluruh halaman, dipakai saat data umum (nama, nomor induk) berubah. */
  onUbah: () => void;
}) {
  const kd = detail.umum.kd_karyawan;
  const p = detail.profil;
  const u = detail.umum;
  const [bukaDataDiri, setBukaDataDiri] = useState(false);
  const izin = useIzinHalaman();

  return (
    <div className="space-y-6">
      <Kartu
        judul="Data diri"
        aksi={izin.edit ? (

          <button type="button" className={tombolHeader} onClick={() => setBukaDataDiri(true)}>
            Ubah
          </button>
) : undefined
        }
      >
        <GridMedan>
          <Medan label="Nomor induk">{u.nomor_induk}</Medan>
          <Medan label="Nama lengkap">{u.nama_lengkap}</Medan>
          <Medan label="Nama panggilan">{u.nama_panggilan}</Medan>
          <Medan label="Gelar">
            {[u.gelar_depan, u.gelar_belakang].filter(Boolean).length > 0
              ? `${u.gelar_depan ?? "-"} / ${u.gelar_belakang ?? "-"}`
              : null}
          </Medan>
          <Medan label="Nomor HP">{u.no_hp}</Medan>
          <Medan label="Tanggal masuk pertama">
            {u.tgl_masuk_pertama ? formatTanggal(u.tgl_masuk_pertama) : null}
          </Medan>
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

      {bukaDataDiri && (
        <DialogDataDiri
          detail={detail}
          onTutup={() => setBukaDataDiri(false)}
          onSelesai={() => {
            setBukaDataDiri(false);
            onUbah();
          }}
        />
      )}

      <KartuIdentitas kd={kd} />

      <KartuRincian<AlamatBaris>
        judul="Alamat"
        bagian="alamat"
        kd={kd}
        ambil={getAlamat}
        kosong="Belum ada alamat"
        labelTambah="Tambah alamat"
        nama="alamat"
        kunci={(a) => a.kd_alamat}
        konteks={(semua, terpilih) => {
          const ktp = semua.find((a) => a.jenis === "KTP" && a.alamat);

          return {
            ...konteksKosong(),
            jenisAlamat: semua.map((a) => a.jenis),
            alamatKtp: ktp && ktp !== terpilih ? keIsian(ktp) : null,
          };
        }}
        render={(baris, aksi) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((a) => (
              <li
                key={a.kd_alamat}
                className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div className="min-w-0">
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
                </div>
                {aksi(a)}
              </li>
            ))}
          </ul>
        )}
      />

      <KartuRincian<KeluargaBaris>
        judul="Keluarga"
        bagian="keluarga"
        kd={kd}
        ambil={getKeluarga}
        kosong="Belum ada data keluarga"
        labelTambah="Tambah anggota keluarga"
        nama="anggota keluarga"
        kunci={(k) => k.kd_keluarga}
        konteks={() => konteksKosong()}
        render={(baris, aksi) => (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[760px]">
              <thead>
                <tr>
                  <th className={thTabel}>Nama</th>
                  <th className={thTabel}>Hubungan</th>
                  <th className={thTabel}>Lahir</th>
                  <th className={thTabel}>Pekerjaan</th>
                  <th className={thTabel}>No. HP</th>
                  <th className={thTabel}>Keterangan</th>
                  <th className={thTabel}>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {baris.map((k) => (
                  <tr key={k.kd_keluarga} className="hover:bg-yellow-300">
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
                    <td className={tdTabel}>{aksi(k)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      />

      <KartuRincian<RekeningBaris>
        judul="Rekening"
        bagian="rekening"
        kd={kd}
        ambil={getRekening}
        kosong="Belum ada rekening"
        labelTambah="Tambah rekening"
        nama="rekening"
        kunci={(r) => r.kd_rekening}
        konteks={(semua, terpilih) => ({
          ...konteksKosong(),
          jumlahRekening: semua.length,
          noRekeningSamar: terpilih?.no_rekening_samar ?? null,
        })}
        render={(baris, aksi) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((r) => (
              <li
                key={r.kd_rekening}
                className="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0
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
                <div className="flex items-center gap-3">
                  {r.utama === "YA" && (
                    <BadgeKecil cls="bg-green-100 text-green-700">Utama</BadgeKecil>
                  )}
                  {aksi(r)}
                </div>
              </li>
            ))}
          </ul>
        )}
      />

      <KartuRincian<PendidikanBaris>
        judul="Pendidikan"
        bagian="pendidikan"
        kd={kd}
        ambil={getPendidikan}
        kosong="Belum ada data pendidikan"
        labelTambah="Tambah pendidikan"
        nama="data pendidikan"
        kunci={(d) => d.kd_pendidikan}
        konteks={() => konteksKosong()}
        render={(baris, aksi) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((d) => (
              <li
                key={d.kd_pendidikan}
                className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div className="min-w-0">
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
                </div>
                {aksi(d)}
              </li>
            ))}
          </ul>
        )}
      />

      <KartuRincian<PengalamanBaris>
        judul="Pengalaman kerja"
        bagian="pengalaman"
        kd={kd}
        ambil={getPengalaman}
        kosong="Belum ada pengalaman kerja"
        labelTambah="Tambah pengalaman kerja"
        nama="pengalaman kerja"
        kunci={(x) => x.kd_pengalaman}
        konteks={() => konteksKosong()}
        render={(baris, aksi) => (
          <ul className="divide-y divide-gray-100">
            {baris.map((x) => (
              <li
                key={x.kd_pengalaman}
                className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div className="min-w-0">
                  <p className="text-sm font-medium text-gray-800">
                    {x.nama_perusahaan}
                    {x.jabatan ? ` · ${x.jabatan}` : ""}
                  </p>
                  <p className="text-xs text-gray-500">
                    {x.tgl_mulai ? formatTanggal(x.tgl_mulai) : "-"} -{" "}
                    {x.tgl_selesai ? formatTanggal(x.tgl_selesai) : "sekarang"}
                  </p>
                  {x.alasan_keluar && (
                    <p className="mt-1 text-xs text-gray-500">Alasan keluar: {x.alasan_keluar}</p>
                  )}
                </div>
                {aksi(x)}
              </li>
            ))}
          </ul>
        )}
      />
    </div>
  );
}
