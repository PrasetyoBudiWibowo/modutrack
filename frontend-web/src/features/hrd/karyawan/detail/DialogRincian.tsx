"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import {
  tambahRincian,
  ubahRincian,
  type BagianRincian,
  type Muatan,
} from "@/service/hrd/karyawanRincianService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import {
  FormAlamat,
  FormKeluarga,
  FormPendidikan,
  FormPengalaman,
  FormRekening,
  KOLOM_WILAYAH,
  type Isian,
} from "./FormRincian";
import { Modal, tombolBatal, tombolUtama } from "./komponenKontrak";

export type KonteksRincian = {
  /** Jenis alamat yang sudah dipakai karyawan ini (KTP, DOMISILI, LAINNYA). */
  jenisAlamat: string[];
  /** Alamat KTP yang ada, untuk tombol "Samakan dengan alamat KTP". */
  alamatKtp: Isian | null;
  /** Jumlah rekening aktif sebelum dialog ini dibuka. */
  jumlahRekening: number;
  /** Nomor rekening yang disamarkan (hanya saat mengubah rekening). */
  noRekeningSamar: string | null;
};

type Props = {
  bagian: BagianRincian;
  kd: string;
  /** Terisi saat mengubah, kosong saat menambah. */
  kdBaris?: string;
  awal?: Isian;
  konteks: KonteksRincian;
  onTutup: () => void;
  onSelesai: () => void;
};

const KOLOM: Record<BagianRincian, string[]> = {
  alamat: [
    "jenis",
    "alamat",
    "rt",
    "rw",
    "kode_pos",
    "kd_provinsi",
    "kd_kabupaten_kota",
    "kd_kecamatan",
    "mode_desa",
    "kd_village",
    "nama_desa_manual",
  ],
  keluarga: [
    "kd_hubungan",
    "nama",
    "jenis_kelamin",
    "tempat_lahir",
    "tgl_lahir",
    "kd_pekerjaan",
    "no_hp",
    "tanggungan",
    "kontak_darurat",
  ],
  rekening: ["kd_bank", "no_rekening", "atas_nama", "cabang_bank", "utama"],
  pendidikan: [
    "kd_jenjang",
    "nama_institusi",
    "jurusan",
    "tahun_masuk",
    "tahun_lulus",
    "nilai_akhir",
    "no_ijazah",
  ],
  pengalaman: [
    "nama_perusahaan",
    "jabatan",
    "tgl_mulai",
    "tgl_selesai",
    "alasan_keluar",
    "keterangan",
  ],
};

const NAMA: Record<BagianRincian, string> = {
  alamat: "alamat",
  keluarga: "anggota keluarga",
  rekening: "rekening",
  pendidikan: "pendidikan",
  pengalaman: "pengalaman kerja",
};

const WAJIB: Record<BagianRincian, Record<string, string>> = {
  alamat: { jenis: "Jenis alamat", alamat: "Alamat" },
  keluarga: { kd_hubungan: "Hubungan", nama: "Nama" },
  rekening: { kd_bank: "Bank", atas_nama: "Atas nama" },
  pendidikan: { kd_jenjang: "Jenjang", nama_institusi: "Nama institusi" },
  pengalaman: { nama_perusahaan: "Nama perusahaan" },
};

/** Isian awal: kolom yang tidak ada diisi teks kosong. */
const awalKosong = (bagian: BagianRincian, awal?: Isian): Isian => {
  const hasil: Isian = {};

  for (const k of KOLOM[bagian]) hasil[k] = awal?.[k] ?? "";

  if (!awal) {
    if (bagian === "keluarga") {
      hasil.tanggungan = "TIDAK";
      hasil.kontak_darurat = "TIDAK";
    }

    if (bagian === "rekening") hasil.utama = "TIDAK";
  }

  return hasil;
};

/** Pemeriksaan ringan di browser. Server tetap penjaga akhir. */
const periksa = (bagian: BagianRincian, ubah: boolean, n: Isian): string | null => {
  for (const [k, label] of Object.entries(WAJIB[bagian])) {
    if ((n[k] ?? "").trim() === "") return `${label} wajib diisi`;
  }

  if (bagian === "alamat") {
    if (n.kode_pos && n.kode_pos.length !== 5) return "Kode pos harus 5 digit";

    const lengkap = [n.kd_provinsi, n.kd_kabupaten_kota, n.kd_kecamatan].filter(Boolean).length;
    const adaDesa = Boolean(n.kd_village || n.nama_desa_manual);

    if (lengkap > 0 && lengkap < 3) {
      return "Provinsi, kabupaten/kota, dan kecamatan harus diisi lengkap";
    }

    if (lengkap === 3 && !adaDesa) return "Pilih desa/kelurahan, atau ketik namanya secara manual";
  }

  if (bagian === "keluarga" && n.kontak_darurat === "YA" && (n.no_hp ?? "").trim() === "") {
    return "Kontak darurat wajib memiliki nomor HP";
  }

  if (bagian === "rekening") {
    const adaNomor = (n.no_rekening ?? "") !== "";

    if (!ubah && !adaNomor) return "Nomor rekening wajib diisi";
    if (adaNomor && (n.no_rekening.length < 5 || n.no_rekening.length > 30)) {
      return "Nomor rekening harus 5 sampai 30 digit";
    }
  }

  if (bagian === "pendidikan") {
    for (const k of ["tahun_masuk", "tahun_lulus"]) {
      if (n[k] && n[k].length !== 4) return "Tahun harus 4 digit";
    }

    if (n.tahun_masuk && n.tahun_lulus && Number(n.tahun_lulus) < Number(n.tahun_masuk)) {
      return "Tahun lulus tidak boleh sebelum tahun masuk";
    }
  }

  if (bagian === "pengalaman") {
    if (n.tgl_selesai && !n.tgl_mulai)
      return "Tanggal mulai wajib diisi bila tanggal selesai diisi";
    if (n.tgl_selesai && n.tgl_mulai && n.tgl_selesai < n.tgl_mulai) {
      return "Tanggal selesai tidak boleh sebelum tanggal mulai";
    }
  }

  return null;
};

/**
 * Menyusun isian yang dikirim. Saat menambah: semua kolom yang terisi.
 * Saat mengubah: hanya kolom yang berbeda dari data awal (kosong = null = hapus nilainya).
 */
const susun = (
  bagian: BagianRincian,
  kdBaris: string | undefined,
  awal: Isian,
  n: Isian,
  pertama: boolean,
): Muatan => {
  const hasil: Muatan = {};

  if (!kdBaris) {
    for (const k of KOLOM[bagian]) {
      const v = (n[k] ?? "").trim();

      if (v !== "") hasil[k] = v;
    }

    // rekening pertama otomatis menjadi utama di server
    if (bagian === "rekening" && pertama) delete hasil.utama;

    return hasil;
  }

  for (const k of KOLOM[bagian]) {
    if (k === "jenis") continue; // jenis alamat tidak dapat diubah

    const baru = (n[k] ?? "").trim();
    const lama = (awal[k] ?? "").trim();

    if (baru !== lama) hasil[k] = baru === "" ? null : baru;
  }

  // wilayah ditulis utuh: satu saja yang berubah, kirim keenamnya
  if (bagian === "alamat" && KOLOM_WILAYAH.some((k) => k in hasil)) {
    for (const k of KOLOM_WILAYAH) {
      const v = (n[k] ?? "").trim();

      hasil[k] = v === "" ? null : v;
    }
  }

  return hasil;
};

export default function DialogRincian({
  bagian,
  kd,
  kdBaris,
  awal,
  konteks,
  onTutup,
  onSelesai,
}: Props) {
  const mode: "tambah" | "ubah" = kdBaris ? "ubah" : "tambah";

  const [awalTetap] = useState(() => awalKosong(bagian, awal));
  const [nilai, setNilai] = useState<Isian>(awalTetap);
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const ubah = (k: string, v: string) => setNilai((lama) => ({ ...lama, [k]: v }));
  const ubahBanyak = (p: Isian) => setNilai((lama) => ({ ...lama, ...p }));

  const pertama = bagian === "rekening" && mode === "tambah" && konteks.jumlahRekening === 0;
  const sudahUtama = awalTetap.utama === "YA";

  const kirim = async () => {
    const salah = periksa(bagian, mode === "ubah", nilai);

    if (salah) return setPesan(salah);

    const muatan = susun(bagian, kdBaris, awalTetap, nilai, pertama);

    if (mode === "ubah" && Object.keys(muatan).length === 0) {
      return setPesan("Tidak ada perubahan data");
    }

    setPesan(null);
    setMengirim(true);

    try {
      if (kdBaris) await ubahRincian(bagian, kdBaris, muatan);
      else await tambahRincian(bagian, kd, muatan);

      toast.success(mode === "ubah" ? "Perubahan disimpan" : "Data ditambahkan");
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Data gagal disimpan"));
      setMengirim(false);
    }
  };

  const props = { nilai, ubah, ubahBanyak, mode };

  return (
    <Modal
      judul={`${mode === "ubah" ? "Ubah" : "Tambah"} ${NAMA[bagian]}`}
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Simpan
          </button>
        </>
      }
    >
      {bagian === "alamat" && (
        <FormAlamat
          {...props}
          jenisTerpakai={new Set(konteks.jenisAlamat)}
          alamatKtp={konteks.alamatKtp}
        />
      )}
      {bagian === "keluarga" && <FormKeluarga {...props} />}
      {bagian === "rekening" && (
        <FormRekening
          {...props}
          noRekeningSamar={konteks.noRekeningSamar}
          rekeningPertama={pertama}
          sudahUtama={sudahUtama}
        />
      )}
      {bagian === "pendidikan" && <FormPendidikan {...props} />}
      {bagian === "pengalaman" && <FormPengalaman {...props} />}

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
