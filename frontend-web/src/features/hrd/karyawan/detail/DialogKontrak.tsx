"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import {
  angkatTetap,
  buatKontrak,
  perpanjangKontrak,
  type HasilKontrak,
} from "@/service/hrd/karyawanKontrakService";
import type { KontrakBaris } from "@/service/hrd/karyawanDetailService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal } from "@/src/lib/format";
import { useOpsiKontrakPenempatan } from "../draft/useOpsiKontrak";
import {
  BarProgres,
  Modal,
  PemilihPdf,
  geserHari,
  inputCls,
  judulDokumenKontrak,
  kapitalkan,
  labelCls,
  tombolBatal,
  tombolUtama,
  unggahDokumenKontrak,
  usulanSelesai,
  useKategoriKontrak,
  type DokumenTertunda,
} from "./komponenKontrak";

export type ModeKontrak = "baru" | "perpanjang" | "angkat";

type Props = {
  kd: string;
  mode: ModeKontrak;
  kontrakLama?: KontrakBaris;
  onTutup: () => void;
  onSelesai: () => void;
  onSebagian: (dokumen: DokumenTertunda) => void;
};

const JUDUL: Record<ModeKontrak, string> = {
  baru: "Kontrak baru",
  perpanjang: "Perpanjang kontrak",
  angkat: "Angkat menjadi karyawan tetap",
};

const periode = (k: KontrakBaris) =>
  `${formatTanggal(k.tgl_mulai ?? k.tgl_efektif)} - ${k.tgl_selesai ? formatTanggal(k.tgl_selesai) : "tanpa batas akhir"}`;

export default function DialogKontrak({
  kd,
  mode,
  kontrakLama,
  onTutup,
  onSelesai,
  onSebagian,
}: Props) {
  const { opsi, memuat: memuatOpsi, galat: galatOpsi } = useOpsiKontrakPenempatan();
  const kategori = useKategoriKontrak(kd);

  const mulaiPerpanjang =
    mode === "perpanjang" && kontrakLama?.tgl_selesai ? geserHari(kontrakLama.tgl_selesai, 1) : "";

  const [kdPerusahaan, setKdPerusahaan] = useState("");
  const [kdJenis, setKdJenis] = useState(
    mode === "perpanjang" ? (kontrakLama?.kd_jenis_kontrak ?? "") : "",
  );
  const [nomor, setNomor] = useState("");
  const [mulai, setMulai] = useState("");
  const [selesai, setSelesai] = useState(
    mode === "perpanjang" && kontrakLama
      ? usulanSelesai(
          kontrakLama.tgl_mulai ?? kontrakLama.tgl_efektif,
          kontrakLama.tgl_selesai,
          mulaiPerpanjang,
        )
      : "",
  );
  const [efektif, setEfektif] = useState("");
  const [keterangan, setKeterangan] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);
  const [progres, setProgres] = useState<number | null>(null);

  const daftarJenis = (opsi?.jenis_kontrak ?? []).filter((j) =>
    mode === "perpanjang"
      ? j.wajib_tanggal === "YA"
      : mode === "angkat"
        ? j.wajib_tanggal === "TIDAK"
        : true,
  );
  const jenis = opsi?.jenis_kontrak.find((j) => j.kd_jenis_kontrak === kdJenis) ?? null;

  const perluTanggal = mode === "perpanjang" || (mode === "baru" && jenis?.wajib_tanggal === "YA");
  const perluEfektif = mode === "angkat" || (mode === "baru" && jenis?.wajib_tanggal === "TIDAK");
  const dokumenWajib = jenis?.wajib_dokumen === "YA";

  const mulaiTampil = mode === "perpanjang" ? mulaiPerpanjang : mulai;

  const validasi = (): string | null => {
    if (mode === "baru" && !kdPerusahaan) return "Pilih perusahaan dulu";
    if (!kdJenis || !jenis) return "Pilih jenis kontrak dulu";

    if (perluTanggal) {
      if (mode === "baru" && !mulai) return "Tanggal mulai wajib diisi";
      if (!selesai) return "Tanggal selesai wajib diisi";
      if (mulaiTampil && selesai < mulaiTampil)
        return "Tanggal selesai tidak boleh sebelum tanggal mulai";
    }

    if (perluEfektif && !efektif)
      return mode === "angkat" ? "Tanggal pengangkatan wajib diisi" : "Tanggal efektif wajib diisi";

    if (dokumenWajib && !file) return "Dokumen kontrak (PDF) wajib dilampirkan";
    if (file && !kategori.memuat && !kategori.kdKategori)
      return "Kategori berkas Kontrak tidak tersedia, dokumen tidak bisa diunggah";
    if (file && kategori.memuat) return "Tunggu sebentar, kategori berkas sedang dimuat";

    return null;
  };

  const simpanKontrak = async (): Promise<HasilKontrak> => {
    const umum = { nomor_kontrak: nomor.trim(), keterangan: keterangan.trim() };

    if (mode === "baru") {
      return (
        await buatKontrak(kd, {
          ...umum,
          kd_perusahaan: kdPerusahaan,
          kd_jenis_kontrak: kdJenis,
          tgl_mulai: perluTanggal ? mulai : "",
          tgl_selesai: perluTanggal ? selesai : "",
          tgl_efektif: perluEfektif ? efektif : "",
        })
      ).data;
    }

    if (mode === "perpanjang" && kontrakLama) {
      return (
        await perpanjangKontrak(kontrakLama.kd_kontrak, {
          ...umum,
          kd_jenis_kontrak: kdJenis,
          tgl_mulai: mulaiPerpanjang,
          tgl_selesai: selesai,
        })
      ).data;
    }

    return (await angkatTetap(kd, { ...umum, kd_jenis_kontrak: kdJenis, tgl_efektif: efektif }))
      .data;
  };

  const kirim = async () => {
    const salah = validasi();

    if (salah) return setPesan(salah);

    setPesan(null);
    setMengirim(true);

    let hasil: HasilKontrak;

    try {
      hasil = await simpanKontrak();
    } catch (error) {
      setPesan(getErrorMessage(error, "Kontrak gagal disimpan"));
      setMengirim(false);
      return;
    }

    let peringatan = hasil.peringatan ?? [];

    if (file && kategori.kdKategori) {
      const tujuan = {
        kd_kontrak: hasil.kd_kontrak,
        judul: judulDokumenKontrak(jenis?.kode, nomor.trim()),
        nomor: nomor.trim() || null,
      };

      setProgres(0);

      try {
        await unggahDokumenKontrak(kd, kategori.kdKategori, tujuan, file, setProgres);
        peringatan = peringatan.filter((p) => !p.startsWith("Dokumen kontrak"));
      } catch (error) {
        toast.success("Kontrak tersimpan");
        onSebagian({
          ...tujuan,
          pesan: getErrorMessage(error, "Dokumen gagal diunggah"),
        });
        return;
      }
    }

    toast.success(
      mode === "baru"
        ? "Kontrak berhasil dibuat"
        : mode === "perpanjang"
          ? "Kontrak berhasil diperpanjang"
          : "Karyawan berhasil diangkat menjadi karyawan tetap",
    );
    peringatan.forEach((p) => toast.warning(p, { duration: 9000 }));
    onSelesai();
  };

  return (
    <Modal
      judul={JUDUL[mode]}
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button
            type="button"
            onClick={kirim}
            disabled={mengirim || memuatOpsi}
            className={tombolUtama}
          >
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Simpan
          </button>
        </>
      }
    >
      {galatOpsi && (
        <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">
          Pilihan perusahaan dan jenis kontrak gagal dimuat. Tutup lalu buka lagi.
        </p>
      )}

      {kontrakLama && (
        <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
          <div className="text-xs text-gray-500">
            {mode === "perpanjang" ? "Menyambung kontrak" : "Kontrak yang sedang berjalan"}
          </div>
          <div className="font-medium">
            {kontrakLama.jenis?.nama ?? "-"}
            {kontrakLama.nomor_kontrak ? ` · ${kontrakLama.nomor_kontrak}` : ""}
          </div>
          <div className="text-xs text-gray-500">
            {kontrakLama.perusahaan?.nama ?? "-"} · {periode(kontrakLama)}
          </div>
        </div>
      )}

      {mode === "baru" && (
        <div>
          <label className={labelCls}>Perusahaan</label>
          <select
            value={kdPerusahaan}
            onChange={(e) => setKdPerusahaan(e.target.value)}
            disabled={mengirim}
            className={inputCls}
          >
            <option value="">Pilih perusahaan</option>
            {opsi?.perusahaan.map((p) => (
              <option key={p.kd_perusahaan} value={p.kd_perusahaan}>
                {p.nama}
              </option>
            ))}
          </select>
        </div>
      )}

      <div>
        <label className={labelCls}>Jenis kontrak</label>
        <select
          value={kdJenis}
          onChange={(e) => setKdJenis(e.target.value)}
          disabled={mengirim}
          className={inputCls}
        >
          <option value="">Pilih jenis kontrak</option>
          {daftarJenis.map((j) => (
            <option key={j.kd_jenis_kontrak} value={j.kd_jenis_kontrak}>
              {j.nama}
            </option>
          ))}
        </select>
      </div>

      {jenis && (
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="sm:col-span-2">
            <label className={labelCls}>Nomor kontrak (opsional)</label>
            <input
              value={nomor}
              onChange={kapitalkan(setNomor)}
              maxLength={100}
              disabled={mengirim}
              className={`${inputCls} uppercase`}
            />
          </div>

          {perluTanggal && (
            <>
              <div>
                <label className={labelCls}>Tanggal mulai</label>
                {mode === "perpanjang" ? (
                  <p
                    className="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm
                      text-gray-700"
                  >
                    {formatTanggal(mulaiPerpanjang)}
                  </p>
                ) : (
                  <InputTanggal value={mulai} onChange={setMulai} disabled={mengirim} />
                )}
                {mode === "perpanjang" && (
                  <p className="mt-1 text-xs text-gray-400">Sehari setelah kontrak lama berakhir</p>
                )}
              </div>
              <div>
                <label className={labelCls}>Tanggal selesai</label>
                <InputTanggal
                  value={selesai}
                  onChange={setSelesai}
                  min={mulaiTampil || undefined}
                  disabled={mengirim}
                />
              </div>
            </>
          )}

          {perluEfektif && (
            <div className="sm:col-span-2">
              <label className={labelCls}>
                {mode === "angkat" ? "Tanggal pengangkatan" : "Tanggal efektif"}
              </label>
              <InputTanggal
                value={efektif}
                onChange={setEfektif}
                min={
                  mode === "angkat" && kontrakLama
                    ? geserHari(kontrakLama.tgl_mulai ?? kontrakLama.tgl_efektif, 1)
                    : undefined
                }
                max={
                  mode === "angkat" && kontrakLama?.tgl_selesai
                    ? geserHari(kontrakLama.tgl_selesai, 1)
                    : undefined
                }
                disabled={mengirim}
              />
              {mode === "angkat" && (
                <p className="mt-1 text-xs text-gray-400">
                  Kontrak yang berjalan ditutup sehari sebelum tanggal ini
                </p>
              )}
            </div>
          )}

          <div className="sm:col-span-2">
            <label className={labelCls}>Keterangan (opsional)</label>
            <textarea
              value={keterangan}
              onChange={kapitalkan(setKeterangan)}
              maxLength={500}
              rows={2}
              disabled={mengirim}
              className={`${inputCls} uppercase`}
            />
          </div>

          <div className="sm:col-span-2">
            <label className={labelCls}>
              Dokumen kontrak (PDF){" "}
              {dokumenWajib ? (
                <span className="text-red-600">wajib</span>
              ) : (
                <span className="font-normal text-gray-400">opsional</span>
              )}
            </label>
            <PemilihPdf
              file={file}
              batas={kategori.batas}
              disabled={mengirim}
              onPilih={(f, salah) => {
                setFile(f);
                setPesan(salah);
              }}
            />
            {kategori.galat && (
              <p className="mt-1 text-xs text-red-600">
                {kategori.galat}{" "}
                <button type="button" onClick={kategori.muatUlang} className="underline">
                  Coba lagi
                </button>
              </p>
            )}
          </div>
        </div>
      )}

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}

      {progres !== null && <BarProgres persen={progres} />}
    </Modal>
  );
}
