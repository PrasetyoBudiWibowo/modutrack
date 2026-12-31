"use client";

import { useState } from "react";
import Swal from "sweetalert2";
import { toast } from "sonner";
import {
  Download,
  ExternalLink,
  FileUp,
  History,
  Lock,
  Plus,
  RefreshCcw,
  Trash2,
} from "lucide-react";
import {
  getBerkas,
  hapusBerkas,
  type BerkasBaris,
  type KategoriBerkas,
} from "@/service/hrd/karyawanDokumenService";
import { formatUkuran } from "@/service/hrd/karyawanBerkasService";
import { berkasDefault } from "@/src/lib/berkasDefault";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";
import { useMuat } from "./useMuat";
import { BadgeKecil, Kartu, Kosong, PanelGalat, PanelMemuat } from "./komponenDetail";
import DialogBerkas from "./DialogBerkas";

const BATAS_PERINGATAN_HARI = 30;

type StatusKedaluwarsa = { label: string; cls: string } | null;

const selisihHari = (akhir: string): number => {
  const a = new Date(`${akhir}T00:00:00`).getTime();
  const b = new Date(`${todayLocal()}T00:00:00`).getTime();

  return Math.round((a - b) / 86_400_000);
};

const statusKedaluwarsa = (b: BerkasBaris): StatusKedaluwarsa => {
  if (!b.tgl_kedaluwarsa || b.status !== "AKTIF") return null;

  const sisa = selisihHari(b.tgl_kedaluwarsa);

  if (sisa < 0) return { label: "Sudah kedaluwarsa", cls: "bg-red-100 text-red-700" };
  if (sisa === 0) return { label: "Kedaluwarsa hari ini", cls: "bg-amber-100 text-amber-700" };
  if (sisa <= BATAS_PERINGATAN_HARI)
    return { label: `Kedaluwarsa ${sisa} hari lagi`, cls: "bg-amber-100 text-amber-700" };

  return null;
};

function Gambar({ b }: { b: BerkasBaris }) {
  const [gagal, setGagal] = useState(false);

  const sumber =
    b.jenis === "pdf" || !b.url_kecil || gagal
      ? berkasDefault(b.jenis === "pdf" ? "pdf" : "gambar")
      : b.url_kecil;

  return (
    // eslint-disable-next-line @next/next/no-img-element
    <img
      src={sumber}
      alt=""
      loading="lazy"
      onError={() => setGagal(true)}
      className="h-14 w-14 shrink-0 rounded-lg border border-gray-200 bg-gray-50 object-cover"
    />
  );
}

type Dialog = { kategoriAwal?: string; mengganti?: BerkasBaris } | null;

export default function TabBerkas({ kd }: { kd: string }) {
  const [semua, setSemua] = useState(false);
  const [filter, setFilter] = useState("");
  const [dialog, setDialog] = useState<Dialog>(null);
  const izin = useIzinHalaman();

  const m = useMuat(() => getBerkas(kd, semua), `${kd}|${semua}`, "Berkas gagal dimuat");

  const hapus = async (b: BerkasBaris) => {
    const hasil = await Swal.fire({
      icon: "warning",
      title: "Hapus berkas?",
      text: `"${b.judul}" tidak akan tampil lagi. Tulis alasannya.`,
      input: "text",
      inputPlaceholder: "ALASAN PENGHAPUSAN",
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
      confirmButtonText: "Ya, hapus",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc2626",
    });

    if (!hasil.isConfirmed) return;

    try {
      await hapusBerkas(kd, b.kd_dokumen, String(hasil.value).trim());
      toast.success("Berkas dihapus");
      m.muatUlang();
    } catch (error) {
      toast.error(getErrorMessage(error, "Berkas gagal dihapus"));
    }
  };

  if (m.memuat) return <PanelMemuat />;
  if (m.galat || !m.data)
    return <PanelGalat pesan={m.galat ?? "Berkas gagal dimuat"} onUlang={m.muatUlang} />;

  const { kategori, berkas, batas } = m.data.data;

  const aktif = berkas.filter((b) => b.status === "AKTIF");
  const jumlahAktif: Record<string, number> = {};
  aktif.forEach((b) => {
    jumlahAktif[b.kd_kategori_berkas] = (jumlahAktif[b.kd_kategori_berkas] ?? 0) + 1;
  });

  const dipakai = kategori.filter((k) =>
    berkas.some((b) => b.kd_kategori_berkas === k.kd_kategori_berkas),
  );
  const kosong = kategori.filter((k) => !jumlahAktif[k.kd_kategori_berkas]);
  const tampil = filter ? dipakai.filter((k) => k.kd_kategori_berkas === filter) : dipakai;

  const barisKategori = (k: KategoriBerkas) =>
    berkas
      .filter((b) => b.kd_kategori_berkas === k.kd_kategori_berkas)
      .sort(
        (a, b) => Number(b.status === "AKTIF") - Number(a.status === "AKTIF") || b.versi - a.versi,
      );

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() => setFilter("")}
            className={`rounded-full border px-3 py-1 text-xs font-medium transition ${
              filter === ""
                ? "border-blue-500 bg-blue-50 text-blue-700"
                : "border-gray-300 text-gray-600 hover:bg-gray-50"
              }`}
          >
            Semua ({aktif.length})
          </button>
          {dipakai.map((k) => (
            <button
              key={k.kd_kategori_berkas}
              type="button"
              onClick={() => setFilter(k.kd_kategori_berkas)}
              className={`rounded-full border px-3 py-1 text-xs font-medium transition ${
                filter === k.kd_kategori_berkas
                  ? "border-blue-500 bg-blue-50 text-blue-700"
                  : "border-gray-300 text-gray-600 hover:bg-gray-50"
              }`}
            >
              {k.nama} ({jumlahAktif[k.kd_kategori_berkas] ?? 0})
            </button>
          ))}
        </div>

        <div className="flex items-center gap-3">
          <label className="inline-flex cursor-pointer items-center gap-1.5 text-xs text-gray-500">
            <input type="checkbox" checked={semua} onChange={(e) => setSemua(e.target.checked)} />
            <History size={14} /> Tampilkan versi lama
          </label>
          {izin.edit && (
<button
            type="button"
            onClick={() => setDialog({})}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
              font-medium text-white transition hover:bg-blue-600"
          >
            <FileUp size={16} /> Unggah berkas
          </button>
)}
        </div>
      </div>

      {tampil.length === 0 ? (
        <Kartu judul="Berkas">
          <Kosong teks={izin.edit ? "Belum ada berkas. Klik Unggah berkas untuk menambahkan." : "Belum ada berkas."} />
        </Kartu>
      ) : (
        tampil.map((k) => (
          <Kartu
            key={k.kd_kategori_berkas}
            judul={k.nama}
            aksi={
              <div className="flex items-center gap-2">
                {k.sensitivitas === "SANGAT_SENSITIF" && (
                  <span
                    title="Berkas sangat sensitif"
                    className="inline-flex items-center gap-1 text-xs text-gray-400"
                  >
                    <Lock size={13} /> Sangat sensitif
                  </span>
                )}
                {izin.edit && k.boleh_banyak === "YA" && (
                  <button
                    type="button"
                    onClick={() => setDialog({ kategoriAwal: k.kd_kategori_berkas })}
                    className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs
                      text-blue-600 transition hover:bg-blue-50"
                  >
                    <Plus size={14} /> Tambah
                  </button>
                )}
              </div>
            }
          >
            <ul className="divide-y divide-gray-100">
              {barisKategori(k).map((b) => {
                const kedaluwarsa = statusKedaluwarsa(b);
                const lama = b.status !== "AKTIF";

                return (
                  <li
                    key={b.kd_dokumen}
                    className={`flex flex-wrap items-center gap-4 py-3 first:pt-0 last:pb-0
                      ${lama ? "opacity-60" : ""}`}
                  >
                    <Gambar b={b} />

                    <div className="min-w-0 flex-1">
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="font-medium break-words text-gray-800">{b.judul}</span>
                        {b.versi > 1 && <BadgeKecil>Versi {b.versi}</BadgeKecil>}
                        {lama && <BadgeKecil cls="bg-gray-100 text-gray-500">Diganti</BadgeKecil>}
                        {kedaluwarsa && (
                          <BadgeKecil cls={kedaluwarsa.cls}>{kedaluwarsa.label}</BadgeKecil>
                        )}
                      </div>
                      <p className="mt-0.5 text-xs break-all text-gray-500">
                        {b.nama_file_asli} · {formatUkuran(b.ukuran_byte)} · diunggah{" "}
                        {formatTanggal(b.tgl_input)} oleh {b.user_input}
                      </p>
                      <p className="text-xs text-gray-400">
                        {[
                          b.nomor_dokumen ? `No. ${b.nomor_dokumen}` : null,
                          b.tgl_terbit ? `Terbit ${formatTanggal(b.tgl_terbit)}` : null,
                          b.tgl_kedaluwarsa
                            ? `Berlaku s.d. ${formatTanggal(b.tgl_kedaluwarsa)}`
                            : null,
                          b.terkait,
                        ]
                          .filter(Boolean)
                          .join(" · ")}
                      </p>
                    </div>

                    <div className="flex items-center gap-1">
                      <a
                        href={b.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Lihat"
                        className="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100
                          hover:text-gray-800"
                      >
                        <ExternalLink size={16} />
                      </a>
                      <a
                        href={b.url_unduh}
                        title="Unduh"
                        className="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100
                          hover:text-gray-800"
                      >
                        <Download size={16} />
                      </a>
                      {!lama && (
                        <>
                          {izin.edit && (
<button
                            type="button"
                            title="Ganti dengan versi baru"
                            onClick={() => setDialog({ mengganti: b })}
                            className="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100
                              hover:text-gray-800"
                          >
                            <RefreshCcw size={16} />
                          </button>
)}
                          {izin.hapus && (
<button
                            type="button"
                            title="Hapus"
                            onClick={() => void hapus(b)}
                            className="rounded-lg p-2 text-gray-500 transition hover:bg-red-50
                              hover:text-red-600"
                          >
                            <Trash2 size={16} />
                          </button>
)}
                        </>
                      )}
                    </div>
                  </li>
                );
              })}
            </ul>
          </Kartu>
        ))
      )}

      {izin.edit && !filter && kosong.length > 0 && (
        <Kartu judul="Kategori yang belum ada berkasnya">
          <div className="flex flex-wrap gap-2">
            {kosong.map((k) => (
              <button
                key={k.kd_kategori_berkas}
                type="button"
                onClick={() => setDialog({ kategoriAwal: k.kd_kategori_berkas })}
                className="inline-flex items-center gap-1.5 rounded-xl border border-dashed
                  border-gray-300 px-3 py-1.5 text-sm text-gray-600 transition hover:border-blue-400
                  hover:bg-blue-50 hover:text-blue-700"
              >
                <Plus size={14} /> {k.nama}
              </button>
            ))}
          </div>
        </Kartu>
      )}

      {dialog && (
        <DialogBerkas
          kd={kd}
          kategori={kategori}
          batas={batas}
          kategoriAwal={dialog.kategoriAwal}
          mengganti={dialog.mengganti}
          jumlahAktif={jumlahAktif}
          onTutup={() => setDialog(null)}
          onSelesai={() => {
            setDialog(null);
            m.muatUlang();
          }}
        />
      )}
    </div>
  );
}
