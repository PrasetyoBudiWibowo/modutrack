"use client";

import { useState } from "react";
import Swal from "sweetalert2";
import { toast } from "sonner";
import { Ban, BadgeCheck, CalendarX2, FileUp, Pencil, Plus, RefreshCcw } from "lucide-react";
import {
  getRiwayatKontrak,
  getRiwayatStatusKerja,
  type KontrakBaris,
  type StatusKerjaBaris,
} from "@/service/hrd/karyawanDetailService";
import { batalkanKontrak } from "@/service/hrd/karyawanKontrakService";
import { batalkanStatusKerja } from "@/service/hrd/karyawanStatusKerjaService";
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
  STATUS_KERJA,
  kapital,
  tdTabel,
  thTabel,
} from "./komponenDetail";
import DialogKontrak, { type ModeKontrak } from "./DialogKontrak";
import DialogAkhiriKontrak from "./DialogAkhiriKontrak";
import DialogDokumenKontrak from "./DialogDokumenKontrak";
import DialogKoreksiPeriode from "./DialogKoreksiPeriode";
import { judulDokumenKontrak, type DokumenTertunda } from "./komponenKontrak";

const periode = (mulai: string | null, selesai: string | null) =>
  `${mulai ? formatTanggal(mulai) : "-"} - ${selesai ? formatTanggal(selesai) : "tanpa batas akhir"}`;

const tombolAksi =
  "inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs font-medium transition";
const tombolBiasa = `${tombolAksi} border-gray-300 text-gray-700 hover:bg-gray-100`;
const tombolBahaya = `${tombolAksi} border-red-200 text-red-600 hover:bg-red-50`;

/** Kontrak yang masih terbuka: belum diakhiri, diperpanjang, atau diangkat tetap. */
const terbuka = (k: KontrakBaris) => k.dibatalkan === "TIDAK" && k.sebab_berakhir === null;

const bisaDiperpanjang = (k: KontrakBaris) => terbuka(k) && k.tgl_selesai !== null;

type Dialog =
  | { jenis: "kontrak"; mode: ModeKontrak; kontrakLama?: KontrakBaris }
  | { jenis: "akhiri"; kontrak: KontrakBaris }
  | { jenis: "koreksi"; kontrak: KontrakBaris }
  | { jenis: "koreksiStatus"; baris: StatusKerjaBaris };

type Props = {
  kd: string;
  onUbah?: () => void;
};

export default function TabKontrak({ kd, onUbah }: Props) {
  const izin = useIzinHalaman();
  const kontrak = useMuat(() => getRiwayatKontrak(kd), kd, "Riwayat kontrak gagal dimuat");
  const status = useMuat(() => getRiwayatStatusKerja(kd), kd, "Riwayat status kerja gagal dimuat");

  const [dialog, setDialog] = useState<Dialog | null>(null);
  const [dokumen, setDokumen] = useState<DokumenTertunda | null>(null);

  const baris = kontrak.data?.data ?? [];

  // Kontrak berjangka yang sedang berjalan: bahan untuk "Angkat tetap"
  const untukDiangkat = baris.find(
    (k) => terbuka(k) && k.jenis?.wajib_tanggal !== "TIDAK" && k.tgl_selesai !== null,
  );

  const muatUlangLokal = () => {
    kontrak.muatUlang();
    status.muatUlang();
  };

  const selesaiSemua = () => {
    setDialog(null);
    setDokumen(null);
    muatUlangLokal();
    onUbah?.();
  };

  const sebagian = (d: DokumenTertunda) => {
    setDialog(null);
    setDokumen(d);
    muatUlangLokal();
  };

  const batalkan = async (k: KontrakBaris) => {
    const hasil = await Swal.fire({
      icon: "warning",
      title: "Batalkan kontrak?",
      text: `Kontrak ${k.jenis?.nama ?? ""}${k.nomor_kontrak ? ` ${k.nomor_kontrak}` : ""} dianggap salah input dan tidak berlaku lagi.${k.kd_kontrak_sebelumnya ? " Kontrak sebelumnya yang ditutup olehnya dibuka kembali." : ""}${k.jumlah_dokumen ? " Berkas dokumennya ikut dihapus." : ""} Tulis alasannya.`,
      input: "text",
      inputPlaceholder: "ALASAN PEMBATALAN",
      didOpen: () => {
        const el = Swal.getInput();

        el?.addEventListener("input", () => {
          const { selectionStart: awal, selectionEnd: akhir } = el;

          el.value = el.value.toUpperCase();
          el.setSelectionRange(awal, akhir);
        });
      },
      inputValidator: (v) => (v.trim().length < 5 ? "Alasan minimal 5 karakter" : undefined),
      preConfirm: (v: string) => v.trim().toUpperCase(),
      showCancelButton: true,
      confirmButtonText: "Ya, batalkan",
      cancelButtonText: "Kembali",
      confirmButtonColor: "#dc2626",
    });

    if (!hasil.isConfirmed) return;

    try {
      const r = await batalkanKontrak(k.kd_kontrak, String(hasil.value).trim());

      toast.success(
        r.data.dibuka_kembali
          ? "Kontrak dibatalkan, kontrak sebelumnya dibuka kembali"
          : "Kontrak dibatalkan",
      );
      muatUlangLokal();
      onUbah?.();
    } catch (error) {
      toast.error(getErrorMessage(error, "Kontrak gagal dibatalkan"));
    }
  };

  // Yang boleh dibatalkan hanya status terbaru, dan hanya bila masih ada status sebelumnya
  const statusAktif = (status.data?.data ?? []).filter((s) => s.dibatalkan === "TIDAK");
  const statusTerbaru = statusAktif.length > 1 ? statusAktif[0] : undefined;

  const batalkanStatus = async (s: StatusKerjaBaris) => {
    const keluar = s.status_kerja === "KELUAR";

    const hasil = await Swal.fire({
      icon: "warning",
      title: "Batalkan status kerja?",
      text: keluar
        ? "Status Keluar dianggap salah input dan status sebelumnya dibuka kembali. Kontrak, penempatan, dan atasan yang ditutup saat keluar TIDAK dibuka otomatis, dan akun login perlu diaktifkan kembali oleh super user. Tulis alasannya."
        : "Status ini dianggap salah input dan status sebelumnya dibuka kembali. Tulis alasannya.",
      input: "text",
      inputPlaceholder: "ALASAN PEMBATALAN",
      didOpen: () => {
        const el = Swal.getInput();

        el?.addEventListener("input", () => {
          const { selectionStart: awal, selectionEnd: akhir } = el;

          el.value = el.value.toUpperCase();
          el.setSelectionRange(awal, akhir);
        });
      },
      inputValidator: (v) => (v.trim().length < 5 ? "Alasan minimal 5 karakter" : undefined),
      preConfirm: (v: string) => v.trim().toUpperCase(),
      showCancelButton: true,
      confirmButtonText: "Ya, batalkan",
      cancelButtonText: "Kembali",
      confirmButtonColor: "#dc2626",
    });

    if (!hasil.isConfirmed) return;

    try {
      const r = await batalkanStatusKerja(s.kd_status_kerja, String(hasil.value).trim());

      toast.success("Status kerja dibatalkan, status sebelumnya dibuka kembali");
      r.data.peringatan.forEach((p) => toast.warning(p, { duration: 12000 }));
      muatUlangLokal();
      onUbah?.();
    } catch (error) {
      toast.error(getErrorMessage(error, "Status kerja gagal dibatalkan"));
    }
  };

  const bukaDokumen = (k: KontrakBaris) =>
    setDokumen({
      kd_kontrak: k.kd_kontrak,
      judul: judulDokumenKontrak(k.jenis?.kode, k.nomor_kontrak),
      nomor: k.nomor_kontrak,
      pesan: null,
    });

  const aksiKepala = (
    <div className="flex flex-wrap gap-2">
      {izin.insert && (
<button
        type="button"
        onClick={() => setDialog({ jenis: "kontrak", mode: "baru" })}
        className="inline-flex items-center gap-1.5 rounded-xl bg-blue-500 px-3 py-1.5 text-xs
          font-medium text-white transition hover:bg-blue-600"
      >
        <Plus size={14} /> Kontrak baru
      </button>
)}
      {izin.edit && (
<button
        type="button"
        disabled={!untukDiangkat}
        title={untukDiangkat ? undefined : "Tidak ada kontrak berjangka yang sedang berjalan"}
        onClick={() => setDialog({ jenis: "kontrak", mode: "angkat", kontrakLama: untukDiangkat })}
        className="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 px-3 py-1.5
          text-xs font-medium text-gray-700 transition hover:bg-gray-100 disabled:cursor-not-allowed
          disabled:opacity-50"
      >
        <BadgeCheck size={14} /> Angkat tetap
      </button>
)}
    </div>
  );

  return (
    <div className="space-y-6">
      <Kartu judul="Riwayat kontrak" aksi={aksiKepala}>
        {kontrak.memuat ? (
          <PanelMemuat />
        ) : kontrak.galat ? (
          <PanelGalat pesan={kontrak.galat} onUlang={kontrak.muatUlang} />
        ) : baris.length === 0 ? (
          <Kosong teks="Belum ada kontrak" />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[900px]">
              <thead>
                <tr>
                  <th className={thTabel}>Jenis</th>
                  <th className={thTabel}>Periode</th>
                  <th className={thTabel}>Perusahaan</th>
                  <th className={thTabel}>No. kontrak</th>
                  <th className={thTabel}>Dokumen</th>
                  <th className={thTabel}>Status</th>
                  <th className={thTabel}>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {baris.map((k) => (
                  <tr key={k.kd_kontrak} className="transition hover:bg-yellow-300">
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
                      {k.dibatalkan === "YA" || k.jumlah_dokumen === undefined ? (
                        <span className="text-gray-400">-</span>
                      ) : k.jumlah_dokumen > 0 ? (
                        <BadgeKecil cls="bg-green-100 text-green-700">
                          {k.jumlah_dokumen} berkas
                        </BadgeKecil>
                      ) : k.jenis?.wajib_dokumen === "TIDAK" ? (
                        <span className="text-gray-400">-</span>
                      ) : (
                        <BadgeKecil cls="bg-amber-100 text-amber-700">Belum ada</BadgeKecil>
                      )}
                    </td>
                    <td className={tdTabel}>
                      <BadgePeriode status={k.status_tampil} />
                      {k.dibatalkan === "YA" && k.alasan_batal && (
                        <div className="mt-1 text-xs text-gray-400">{k.alasan_batal}</div>
                      )}
                    </td>
                    <td className={tdTabel}>
                      {k.dibatalkan === "TIDAK" && (
                        <div className="flex flex-wrap gap-1.5">
                          {izin.edit && bisaDiperpanjang(k) && (
                            <button
                              type="button"
                              className={tombolBiasa}
                              onClick={() =>
                                setDialog({ jenis: "kontrak", mode: "perpanjang", kontrakLama: k })
                              }
                            >
                              <RefreshCcw size={12} /> Perpanjang
                            </button>
                          )}
                          {izin.edit && k.jumlah_dokumen === 0 && (
                            <button
                              type="button"
                              className={tombolBiasa}
                              onClick={() => bukaDokumen(k)}
                            >
                              <FileUp size={12} /> Unggah dokumen
                            </button>
                          )}
                          {izin.edit && terbuka(k) && (
                            <button
                              type="button"
                              className={tombolBiasa}
                              title="Hanya menutup kontrak. Untuk memberhentikan karyawan, gunakan tombol Karyawan keluar di kepala halaman"
                              onClick={() => setDialog({ jenis: "akhiri", kontrak: k })}
                            >
                              <CalendarX2 size={12} /> Akhiri
                            </button>
                          )}
                          {izin.edit && (
<button
                            type="button"
                            className={tombolBiasa}
                            title="Perbaiki tanggal mulai atau selesai yang salah input"
                            onClick={() => setDialog({ jenis: "koreksi", kontrak: k })}
                          >
                            <Pencil size={12} /> Koreksi
                          </button>
)}
                          {izin.hapus && (
<button
                            type="button"
                            className={tombolBahaya}
                            onClick={() => void batalkan(k)}
                          >
                            <Ban size={12} /> Batalkan
                          </button>
)}
                        </div>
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
                  {s.dibatalkan === "YA" && s.alasan_batal && (
                    <p className="mt-1 text-xs text-gray-400">{s.alasan_batal}</p>
                  )}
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
                <div className="flex items-center gap-2">
                  <BadgePeriode status={s.status_tampil} />
                  {izin.edit && s.dibatalkan === "TIDAK" && s.status_kerja !== "KELUAR" && (
                    <button
                      type="button"
                      className={tombolBiasa}
                      title="Perbaiki tanggal mulai atau selesai yang salah input"
                      onClick={() => setDialog({ jenis: "koreksiStatus", baris: s })}
                    >
                      <Pencil size={12} /> Koreksi
                    </button>
                  )}
                  {izin.hapus && statusTerbaru?.kd_status_kerja === s.kd_status_kerja && (
                    <button
                      type="button"
                      className={tombolBahaya}
                      onClick={() => void batalkanStatus(s)}
                    >
                      <Ban size={12} /> Batalkan
                    </button>
                  )}
                </div>
              </li>
            ))}
          </ul>
        )}
      </Kartu>

      {dialog?.jenis === "kontrak" && (
        <DialogKontrak
          kd={kd}
          mode={dialog.mode}
          kontrakLama={dialog.kontrakLama}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiSemua}
          onSebagian={sebagian}
        />
      )}

      {dialog?.jenis === "akhiri" && (
        <DialogAkhiriKontrak
          kontrak={dialog.kontrak}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiSemua}
        />
      )}

      {dialog?.jenis === "koreksi" && (
        <DialogKoreksiPeriode
          jenis="kontrak"
          kd={dialog.kontrak.kd_kontrak}
          judul="Koreksi periode kontrak"
          ringkasan={`${dialog.kontrak.jenis?.nama ?? "-"}${
            dialog.kontrak.nomor_kontrak ? ` · ${dialog.kontrak.nomor_kontrak}` : ""
          }`}
          rincian={dialog.kontrak.perusahaan?.nama ?? "-"}
          mulai={dialog.kontrak.tgl_mulai ?? dialog.kontrak.tgl_efektif}
          selesai={dialog.kontrak.tgl_selesai}
          selesaiWajib={dialog.kontrak.jenis?.wajib_tanggal !== "TIDAK"}
          selesaiTerkunci={dialog.kontrak.tgl_mulai === null}
          catatan={
            dialog.kontrak.tgl_mulai === null
              ? "Untuk karyawan tetap hanya tanggal mulai (tanggal efektif) yang dapat dikoreksi. Untuk menutup kontrak gunakan Akhiri."
              : undefined
          }
          onTutup={() => setDialog(null)}
          onSelesai={selesaiSemua}
        />
      )}

      {dialog?.jenis === "koreksiStatus" && (
        <DialogKoreksiPeriode
          jenis="status-kerja"
          kd={dialog.baris.kd_status_kerja}
          judul="Koreksi periode status kerja"
          ringkasan={STATUS_KERJA[dialog.baris.status_kerja].label}
          rincian="Status kerja"
          mulai={dialog.baris.tgl_mulai}
          selesai={dialog.baris.tgl_selesai}
          onTutup={() => setDialog(null)}
          onSelesai={selesaiSemua}
        />
      )}

      {dokumen && (
        <DialogDokumenKontrak
          kd={kd}
          tujuan={dokumen}
          onTutup={selesaiSemua}
          onSelesai={selesaiSemua}
        />
      )}
    </div>
  );
}
