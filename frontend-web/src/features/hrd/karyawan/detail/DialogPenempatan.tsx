"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import {
  mutasiKaryawan,
  tempatkanTambahan,
  type IsianPenempatan,
} from "@/service/hrd/karyawanPenempatanService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { formatTanggal, todayLocal } from "@/src/lib/format";
import { useOpsiKontrakPenempatan } from "../draft/useOpsiKontrak";
import PilihStruktur, { type PilihanStruktur } from "./PilihStruktur";
import {
  BarProgres,
  Modal,
  PemilihPdf,
  geserHari,
  inputCls,
  kapitalkan,
  labelCls,
  tombolBatal,
  tombolUtama,
} from "./komponenKontrak";
import {
  judulSkPenempatan,
  unggahSkPenempatan,
  useKategoriSkPenempatan,
  type DokumenPenempatanTertunda,
  type PenempatanLengkap,
} from "./komponenPenempatan";

type Props = {
  kd: string;
  mode: "mutasi" | "tambahan";
  /** Penempatan utama yang sedang berjalan (acuan perusahaan dan tanggal paling awal untuk mutasi). */
  utama: PenempatanLengkap | null;
  onTutup: () => void;
  onSelesai: (tertunda?: DokumenPenempatanTertunda) => void;
};

export default function DialogPenempatan({ kd, mode, utama, onTutup, onSelesai }: Props) {
  const mutasi = mode === "mutasi";
  const { opsi, memuat: memuatOpsi, galat: galatOpsi } = useOpsiKontrakPenempatan();
  const kategori = useKategoriSkPenempatan(kd);

  const [kdPerusahaan, setKdPerusahaan] = useState(utama?.kd_perusahaan ?? "");
  const [struktur, setStruktur] = useState<PilihanStruktur>({
    kdDivisi: "",
    kdDepartemen: "",
    kdJabatan: "",
  });
  const [kdJenis, setKdJenis] = useState("");
  const [sementara, setSementara] = useState(false);
  const [mulai, setMulai] = useState(todayLocal());
  const [selesai, setSelesai] = useState("");
  const [nomorSk, setNomorSk] = useState("");
  const [tglSk, setTglSk] = useState("");
  const [alasan, setAlasan] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);
  const [progres, setProgres] = useState(0);
  const [mengunggah, setMengunggah] = useState(false);

  const palingAwal = mutasi && utama ? geserHari(utama.tgl_mulai, 1) : undefined;
  const perluSelesai = mutasi && sementara;
  const jenisTerpilih = opsi?.jenis_penempatan.find((j) => j.kd_jenis_penempatan === kdJenis);

  const kirim = async () => {
    if (!kdPerusahaan) return setPesan("Pilih perusahaan dulu");
    if (!struktur.kdJabatan) return setPesan("Pilih jabatan dulu");
    if (!kdJenis) return setPesan("Pilih jenis penempatan dulu");
    if (!mulai) return setPesan("Tanggal mulai wajib diisi");
    if (palingAwal && mulai < palingAwal)
      return setPesan(`Tanggal mulai paling awal ${formatTanggal(palingAwal)}`);
    if (perluSelesai && !selesai) return setPesan("Isi tanggal selesai mutasi sementara");
    if (selesai && selesai < mulai)
      return setPesan("Tanggal selesai tidak boleh sebelum tanggal mulai");
    if (file && !kategori.kdKategori) return setPesan("Kategori berkas SK tidak tersedia");

    const isian: IsianPenempatan = {
      kd_perusahaan: kdPerusahaan,
      kd_divisi: struktur.kdDivisi,
      kd_departemen: struktur.kdDepartemen,
      kd_jabatan: struktur.kdJabatan,
      kd_jenis_penempatan: kdJenis,
      tgl_mulai: mulai,
      tgl_selesai: selesai,
      nomor_sk: nomorSk.trim(),
      tgl_sk: tglSk,
      alasan: alasan.trim(),
    };

    setPesan(null);
    setMengirim(true);

    let kdPenempatan: string;

    try {
      const res = await (mutasi ? mutasiKaryawan(kd, isian) : tempatkanTambahan(kd, isian));

      kdPenempatan = res.data.kd_penempatan;
      toast.success(mutasi ? "Mutasi dicatat" : "Penempatan tambahan dicatat");
      res.data.peringatan?.forEach((p) => toast.warning(p, { duration: 9000 }));
    } catch (error) {
      setPesan(getErrorMessage(error, "Penempatan gagal disimpan"));
      setMengirim(false);

      return;
    }

    // Langkah 2: SK (PDF). Penempatan sudah tersimpan; bila unggah gagal, SK bisa diunggah lagi dari tabel.
    if (!file || !kategori.kdKategori) return onSelesai();

    const tujuan = {
      kd_penempatan: kdPenempatan,
      judul: judulSkPenempatan(jenisTerpilih?.nama, nomorSk.trim()),
      nomor: nomorSk.trim() || null,
    };

    setMengunggah(true);

    try {
      await unggahSkPenempatan(kd, kategori.kdKategori, tujuan, file, setProgres);
      toast.success("SK diunggah");
      onSelesai();
    } catch (error) {
      onSelesai({ ...tujuan, pesan: getErrorMessage(error, "SK gagal diunggah") });
    }
  };

  const sibuk = mengirim || mengunggah;

  return (
    <Modal
      judul={mutasi ? "Mutasi karyawan" : "Penempatan tambahan"}
      onTutup={onTutup}
      terkunci={sibuk}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={sibuk} className={tombolBatal}>
            Batal
          </button>
          <button
            type="button"
            onClick={kirim}
            disabled={sibuk || memuatOpsi || galatOpsi}
            className={tombolUtama}
          >
            {sibuk && <LoaderCircle size={16} className="animate-spin" />}
            {mutasi ? "Simpan mutasi" : "Simpan penempatan"}
          </button>
        </>
      }
    >
      {mutasi ? (
        utama ? (
          <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
            <div className="text-xs text-gray-500">Penempatan utama sekarang</div>
            <div className="font-medium">
              {utama.jabatan?.nama_jabatan ?? "-"} · {utama.perusahaan?.nama ?? "-"}
            </div>
            <div className="text-xs text-gray-500">
              Sejak {formatTanggal(utama.tgl_mulai)}. Ditutup otomatis sehari sebelum mutasi mulai.
            </div>
          </div>
        ) : (
          <p className="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
            Karyawan belum punya penempatan utama yang berjalan, jadi tidak ada yang dimutasi.
          </p>
        )
      ) : (
        <p className="rounded-xl bg-blue-50 px-3 py-2 text-xs text-blue-700">
          Penempatan tambahan adalah rangkap tugas. Penempatan utama karyawan tidak berubah.
        </p>
      )}

      {galatOpsi && (
        <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">
          Pilihan perusahaan dan jenis penempatan gagal dimuat. Tutup lalu buka lagi.
        </p>
      )}

      <div>
        <label className={labelCls}>Perusahaan</label>
        <select
          value={kdPerusahaan}
          onChange={(e) => {
            setKdPerusahaan(e.target.value);
            setStruktur({ kdDivisi: "", kdDepartemen: "", kdJabatan: "" });
          }}
          disabled={sibuk || mutasi}
          className={inputCls}
        >
          <option value="">{memuatOpsi ? "Memuat..." : "Pilih perusahaan"}</option>
          {(opsi?.perusahaan ?? []).map((p) => (
            <option key={p.kd_perusahaan} value={p.kd_perusahaan}>
              {p.nama}
            </option>
          ))}
        </select>
        {mutasi && (
          <p className="mt-1 text-xs text-gray-400">
            Mutasi dalam perusahaan yang sama. Pindah perusahaan dilakukan lewat kontrak baru.
          </p>
        )}
      </div>

      <PilihStruktur
        kdPerusahaan={kdPerusahaan}
        nilai={struktur}
        onUbah={setStruktur}
        disabled={sibuk}
      />

      <div>
        <label className={labelCls}>Jenis penempatan</label>
        <select
          value={kdJenis}
          onChange={(e) => setKdJenis(e.target.value)}
          disabled={sibuk}
          className={inputCls}
        >
          <option value="">{memuatOpsi ? "Memuat..." : "Pilih jenis penempatan"}</option>
          {(opsi?.jenis_penempatan ?? []).map((j) => (
            <option key={j.kd_jenis_penempatan} value={j.kd_jenis_penempatan}>
              {j.nama}
            </option>
          ))}
        </select>
      </div>

      {mutasi && (
        <fieldset className="space-y-2">
          <legend className={labelCls}>Lama mutasi</legend>
          {[
            { nilai: false, label: "Seterusnya (permanen)" },
            { nilai: true, label: "Sementara, kembali otomatis ke penempatan semula" },
          ].map((o) => (
            <label key={String(o.nilai)} className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="radio"
                name="lama-mutasi"
                checked={sementara === o.nilai}
                onChange={() => {
                  setSementara(o.nilai);
                  if (!o.nilai) setSelesai("");
                }}
                disabled={sibuk}
              />
              {o.label}
            </label>
          ))}
        </fieldset>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Tanggal mulai</label>
          <InputTanggal value={mulai} onChange={setMulai} min={palingAwal} disabled={sibuk} />
        </div>
        {(perluSelesai || !mutasi) && (
          <div>
            <label className={labelCls}>Tanggal selesai{perluSelesai ? "" : " (opsional)"}</label>
            <InputTanggal value={selesai} onChange={setSelesai} min={mulai} disabled={sibuk} />
          </div>
        )}
      </div>

      {perluSelesai && (
        <p className="rounded-xl bg-blue-50 px-3 py-2 text-xs text-blue-700">
          {selesai
            ? `Sehari setelah ${formatTanggal(selesai)}, karyawan kembali otomatis ke penempatan semula. `
            : "Karyawan kembali otomatis ke penempatan semula sehari setelah tanggal selesai. "}
          Jika mutasi diperpanjang atau dipindah lagi, catat mutasi baru.
        </p>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Nomor SK (opsional)</label>
          <input
            value={nomorSk}
            onChange={kapitalkan(setNomorSk)}
            maxLength={100}
            disabled={sibuk}
            className={`${inputCls} uppercase`}
          />
        </div>
        <div>
          <label className={labelCls}>Tanggal SK (opsional)</label>
          <InputTanggal value={tglSk} onChange={setTglSk} max={todayLocal()} disabled={sibuk} />
        </div>
        <div className="sm:col-span-2">
          <label className={labelCls}>Alasan (opsional)</label>
          <textarea
            value={alasan}
            onChange={kapitalkan(setAlasan)}
            maxLength={500}
            rows={2}
            disabled={sibuk}
            className={`${inputCls} uppercase`}
          />
        </div>
      </div>

      <div>
        <label className={labelCls}>Dokumen SK (PDF, opsional)</label>
        <PemilihPdf
          file={file}
          batas={kategori.batas}
          disabled={sibuk}
          onPilih={(f, salah) => {
            setFile(f);
            setPesan(salah);
          }}
        />
        <p className="mt-1 text-xs text-gray-400">
          Penempatan disimpan dulu, lalu SK diunggah. Jika unggah gagal, SK bisa diunggah ulang dari
          tabel.
        </p>
      </div>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}

      {mengunggah && <BarProgres persen={progres} />}
    </Modal>
  );
}
