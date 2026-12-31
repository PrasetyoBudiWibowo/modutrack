"use client";

import { useState } from "react";
import { toast } from "sonner";
import { Pencil } from "lucide-react";
import { getRiwayatAtasan, getRiwayatPenempatan } from "@/service/hrd/karyawanDetailService";
import type { AtasanBaris } from "@/service/hrd/karyawanDetailService";
import { batalkanAtasan, tutupAtasan } from "@/service/hrd/karyawanAtasanService";
import { batalkanPenempatan, tutupPenempatan } from "@/service/hrd/karyawanPenempatanService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";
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
import {
  hitungStatus,
  judulSkPenempatan,
  mintaAlasan,
  type DokumenPenempatanTertunda,
  type PenempatanLengkap,
} from "./komponenPenempatan";
import DialogPenempatan from "./DialogPenempatan";
import DialogSkPenempatan from "./DialogSkPenempatan";
import DialogAkhiriPeriode from "./DialogAkhiriPeriode";
import DialogAtasan from "./DialogAtasan";
import DialogKoreksiPeriode from "./DialogKoreksiPeriode";

const periode = (mulai: string, selesai: string | null) =>
  `${formatTanggal(mulai)} - ${selesai ? formatTanggal(selesai) : "sekarang"}`;

const tombolKecil =
  "rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 " +
  "transition hover:bg-yellow-100 disabled:cursor-not-allowed disabled:opacity-50";
const tombolKecilMerah =
  "rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-medium text-red-600 " +
  "transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50";
const tombolHeader =
  "rounded-xl border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 " +
  "transition hover:bg-yellow-100 disabled:cursor-not-allowed disabled:opacity-50";

type Dialog =
  | { jenis: "mutasi" }
  | { jenis: "tambahan" }
  | { jenis: "sk"; tujuan: DokumenPenempatanTertunda }
  | { jenis: "akhiri"; baris: PenempatanLengkap }
  | { jenis: "atasan" }
  | { jenis: "akhiriAtasan"; baris: AtasanBaris }
  | { jenis: "koreksi"; baris: PenempatanLengkap }
  | { jenis: "koreksiAtasan"; baris: AtasanBaris };

type Props = { kd: string; onUbah?: () => void };

export default function TabPenempatan({ kd, onUbah }: Props) {
  const izin = useIzinHalaman();
  const penempatan = useMuat(() => getRiwayatPenempatan(kd), kd, "Riwayat penempatan gagal dimuat");
  const atasan = useMuat(() => getRiwayatAtasan(kd), kd, "Riwayat atasan gagal dimuat");

  const [dialog, setDialog] = useState<Dialog | null>(null);

  const daftar = (penempatan.data?.data ?? []) as PenempatanLengkap[];
  const utama = daftar.find((p) => p.sifat === "UTAMA" && p.status_tampil === "BERJALAN") ?? null;

  const selesai = () => {
    setDialog(null);
    penempatan.muatUlang();
    atasan.muatUlang();
    onUbah?.();
  };

  const selesaiDenganSk = (tertunda?: DokumenPenempatanTertunda) => {
    selesai();

    // Penempatan sudah tersimpan tetapi SK gagal diunggah: langsung tawarkan unggah ulang
    if (tertunda) setDialog({ jenis: "sk", tujuan: tertunda });
  };

  const batalkan = async (p: PenempatanLengkap) => {
    const alasan = await mintaAlasan({
      title: "Batalkan penempatan?",
      text:
        p.sifat === "UTAMA"
          ? "Penempatan ini dianggap salah input. Penempatan sebelumnya dibuka kembali, dan penempatan 'kembali otomatis' miliknya (bila ada) ikut dibatalkan."
          : "Penempatan tambahan ini dianggap salah input.",
      tombol: "Ya, batalkan",
    });

    if (!alasan) return;

    try {
      const r = await batalkanPenempatan(p.kd_penempatan, alasan);

      toast.success(
        r.data.dibuka_kembali
          ? "Penempatan dibatalkan, penempatan sebelumnya dibuka kembali"
          : "Penempatan dibatalkan",
      );
      selesai();
    } catch (error) {
      toast.error(getErrorMessage(error, "Penempatan gagal dibatalkan"));
    }
  };

  const batalkanAts = async (a: AtasanBaris) => {
    const alasan = await mintaAlasan({
      title: "Batalkan atasan?",
      text: "Penetapan atasan ini dianggap salah input. Atasan sebelumnya dibuka kembali.",
      tombol: "Ya, batalkan",
    });

    if (!alasan) return;

    try {
      await batalkanAtasan(a.kd_karyawan_atasan, alasan);
      toast.success("Atasan dibatalkan");
      selesai();
    } catch (error) {
      toast.error(getErrorMessage(error, "Atasan gagal dibatalkan"));
    }
  };

  return (
    <div className="space-y-6">
      <Kartu
        judul="Riwayat penempatan"
        aksi={
          <div className="flex flex-wrap gap-2">
            {izin.edit && (
<button
              type="button"
              onClick={() => setDialog({ jenis: "mutasi" })}
              disabled={!utama}
              title={utama ? undefined : "Tidak ada penempatan utama yang berjalan"}
              className={tombolHeader}
            >
              Mutasi
            </button>
)}
            {izin.insert && (
<button
              type="button"
              onClick={() => setDialog({ jenis: "tambahan" })}
              className={tombolHeader}
            >
              Penempatan tambahan
            </button>
)}
          </div>
        }
      >
        {penempatan.memuat ? (
          <PanelMemuat />
        ) : penempatan.galat ? (
          <PanelGalat pesan={penempatan.galat} onUlang={penempatan.muatUlang} />
        ) : daftar.length === 0 ? (
          <Kosong teks="Belum ada penempatan" />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[900px]">
              <thead>
                <tr>
                  <th className={thTabel}>Penempatan</th>
                  <th className={thTabel}>Periode</th>
                  <th className={thTabel}>Jenis</th>
                  <th className={thTabel}>SK</th>
                  <th className={thTabel}>Status</th>
                  <th className={thTabel}>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {daftar.map((p) => {
                  const aktif = p.dibatalkan === "TIDAK";
                  const belumSelesai =
                    p.status_tampil === "BERJALAN" || p.status_tampil === "AKAN_DATANG";

                  return (
                    <tr key={p.kd_penempatan} className="hover:bg-yellow-300">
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
                          {p.kembali_otomatis && (
                            <BadgeKecil cls="bg-teal-100 text-teal-700">
                              Kembali otomatis
                            </BadgeKecil>
                          )}
                        </div>
                        <div className="text-xs text-gray-500">
                          {[
                            p.perusahaan?.nama,
                            p.divisi?.nama_divisi,
                            p.departemen?.nama_departemen,
                          ]
                            .filter(Boolean)
                            .join(" › ")}
                        </div>
                      </td>
                      <td className={`${tdTabel} whitespace-nowrap`}>
                        {periode(p.tgl_mulai, p.tgl_selesai)}
                      </td>
                      <td className={tdTabel}>
                        {p.jenis?.nama ?? "-"}
                        {p.alasan && !p.kembali_otomatis && (
                          <div className="text-xs text-gray-400">{p.alasan}</div>
                        )}
                        {p.alasan_batal && (
                          <div className="text-xs text-red-500">Batal: {p.alasan_batal}</div>
                        )}
                      </td>
                      <td className={tdTabel}>
                        {p.nomor_sk ?? "-"}
                        {p.tgl_sk && (
                          <div className="text-xs text-gray-400">{formatTanggal(p.tgl_sk)}</div>
                        )}
                        {aktif && !p.kembali_otomatis && (
                          <div className="text-xs">
                            {(p.jumlah_dokumen ?? 0) > 0 ? (
                              <span className="text-green-600">PDF terunggah</span>
                            ) : (
                              <span className="text-amber-600">PDF belum ada</span>
                            )}
                          </div>
                        )}
                      </td>
                      <td className={tdTabel}>
                        <BadgePeriode status={p.status_tampil} />
                      </td>
                      <td className={tdTabel}>
                        {aktif && (
                          <div className="flex flex-wrap gap-1.5">
                            {izin.edit && !p.kembali_otomatis && (p.jumlah_dokumen ?? 0) === 0 && (
                              <button
                                type="button"
                                className={tombolKecil}
                                onClick={() =>
                                  setDialog({
                                    jenis: "sk",
                                    tujuan: {
                                      kd_penempatan: p.kd_penempatan,
                                      judul: judulSkPenempatan(p.jenis?.nama, p.nomor_sk),
                                      nomor: p.nomor_sk,
                                      pesan: null,
                                    },
                                  })
                                }
                              >
                                Unggah SK
                              </button>
                            )}
                            {izin.edit && belumSelesai && !p.kembali_otomatis && (
                              <button
                                type="button"
                                className={tombolKecil}
                                onClick={() => setDialog({ jenis: "akhiri", baris: p })}
                              >
                                Akhiri
                              </button>
                            )}
                            {izin.edit && (
<button
                              type="button"
                              className={tombolKecil}
                              title="Perbaiki tanggal mulai atau selesai yang salah input"
                              onClick={() => setDialog({ jenis: "koreksi", baris: p })}
                            >
                              <Pencil size={11} className="mr-1 inline" />
                              Koreksi
                            </button>
)}
                            {izin.hapus && !p.kembali_otomatis && (
                              <button
                                type="button"
                                className={tombolKecilMerah}
                                onClick={() => batalkan(p)}
                              >
                                Batalkan
                              </button>
                            )}
                          </div>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </Kartu>

      <Kartu
        judul="Riwayat atasan"
        aksi={izin.insert ? (

          <button
            type="button"
            onClick={() => setDialog({ jenis: "atasan" })}
            className={tombolHeader}
          >
            Tetapkan atasan
          </button>
) : undefined
        }
      >
        {atasan.memuat ? (
          <PanelMemuat />
        ) : atasan.galat ? (
          <PanelGalat pesan={atasan.galat} onUlang={atasan.muatUlang} />
        ) : !atasan.data || atasan.data.data.length === 0 ? (
          <Kosong teks="Belum ada atasan tercatat" />
        ) : (
          <ul className="divide-y divide-gray-100">
            {atasan.data.data.map((a) => {
              const status = hitungStatus(a.tgl_mulai, a.tgl_selesai, a.dibatalkan);
              const belumSelesai = status === "BERJALAN" || status === "AKAN_DATANG";

              return (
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
                  <div className="flex items-center gap-2">
                    <BadgePeriode status={status} />
                    {a.dibatalkan === "TIDAK" && (
                      <>
                        {izin.edit && belumSelesai && (
                          <button
                            type="button"
                            className={tombolKecil}
                            onClick={() => setDialog({ jenis: "akhiriAtasan", baris: a })}
                          >
                            Akhiri
                          </button>
                        )}
                        {izin.edit && (
<button
                          type="button"
                          className={tombolKecil}
                          title="Perbaiki tanggal mulai atau selesai yang salah input"
                          onClick={() => setDialog({ jenis: "koreksiAtasan", baris: a })}
                        >
                          <Pencil size={11} className="mr-1 inline" />
                          Koreksi
                        </button>
)}
                        {izin.hapus && (
<button
                          type="button"
                          className={tombolKecilMerah}
                          onClick={() => batalkanAts(a)}
                        >
                          Batalkan
                        </button>
)}
                      </>
                    )}
                  </div>
                </li>
              );
            })}
          </ul>
        )}
      </Kartu>

      {dialog?.jenis === "mutasi" && (
        <DialogPenempatan
          kd={kd}
          mode="mutasi"
          utama={utama}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiDenganSk}
        />
      )}

      {dialog?.jenis === "tambahan" && (
        <DialogPenempatan
          kd={kd}
          mode="tambahan"
          utama={utama}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiDenganSk}
        />
      )}

      {dialog?.jenis === "sk" && (
        <DialogSkPenempatan
          kd={kd}
          tujuan={dialog.tujuan}
          onTutup={() => setDialog(null)}
          onSelesai={selesai}
        />
      )}

      {dialog?.jenis === "akhiri" && (
        <DialogAkhiriPeriode
          judul="Akhiri penempatan"
          ringkasan={dialog.baris.jabatan?.nama_jabatan ?? dialog.baris.perusahaan?.nama ?? "-"}
          rincian={dialog.baris.sifat === "UTAMA" ? "Penempatan utama" : "Penempatan tambahan"}
          mulai={dialog.baris.tgl_mulai}
          selesaiSemula={dialog.baris.tgl_selesai}
          catatan="Mengakhiri penempatan tidak membuat penempatan baru. Untuk memindahkan karyawan, gunakan Mutasi."
          onKirim={(tgl, alasan) => tutupPenempatan(dialog.baris.kd_penempatan, tgl, alasan)}
          onTutup={() => setDialog(null)}
          onSelesai={selesai}
        />
      )}

      {dialog?.jenis === "atasan" && (
        <DialogAtasan kd={kd} onTutup={() => setDialog(null)} onSelesai={selesai} />
      )}

      {dialog?.jenis === "koreksi" && (
        <DialogKoreksiPeriode
          jenis="penempatan"
          kd={dialog.baris.kd_penempatan}
          judul="Koreksi periode penempatan"
          ringkasan={dialog.baris.jabatan?.nama_jabatan ?? dialog.baris.perusahaan?.nama ?? "-"}
          rincian={dialog.baris.sifat === "UTAMA" ? "Penempatan utama" : "Penempatan tambahan"}
          mulai={dialog.baris.tgl_mulai}
          selesai={dialog.baris.tgl_selesai}
          onTutup={() => setDialog(null)}
          onSelesai={selesai}
        />
      )}

      {dialog?.jenis === "koreksiAtasan" && (
        <DialogKoreksiPeriode
          jenis="atasan"
          kd={dialog.baris.kd_karyawan_atasan}
          judul="Koreksi periode atasan"
          ringkasan={dialog.baris.atasan?.nama_lengkap ?? "-"}
          rincian="Atasan langsung"
          mulai={dialog.baris.tgl_mulai}
          selesai={dialog.baris.tgl_selesai}
          onTutup={() => setDialog(null)}
          onSelesai={selesai}
        />
      )}

      {dialog?.jenis === "akhiriAtasan" && (
        <DialogAkhiriPeriode
          judul="Akhiri atasan"
          ringkasan={dialog.baris.atasan?.nama_lengkap ?? "-"}
          rincian="Atasan langsung"
          mulai={dialog.baris.tgl_mulai}
          selesaiSemula={dialog.baris.tgl_selesai}
          onKirim={(tgl, alasan) => tutupAtasan(dialog.baris.kd_karyawan_atasan, tgl, alasan)}
          onTutup={() => setDialog(null)}
          onSelesai={selesai}
        />
      )}
    </div>
  );
}
