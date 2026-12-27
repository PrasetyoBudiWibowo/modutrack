"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import type { DetailKaryawan } from "@/service/hrd/karyawanDetailService";
import { ubahDataUmum, ubahProfil, type Muatan } from "@/service/hrd/karyawanRincianService";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";
import { Field, inputCls } from "../draft/FieldDraft";
import TempatLahirSelect from "../draft/TempatLahirSelect";
import { Modal, kapitalkan, tombolBatal, tombolUtama } from "./komponenKontrak";

type Props = {
  detail: DetailKaryawan;
  onTutup: () => void;
  onSelesai: (umumBerubah: boolean) => void;
};

type Isian = Record<string, string>;

const KOLOM_UMUM = [
  "nomor_induk",
  "nama_lengkap",
  "nama_panggilan",
  "gelar_depan",
  "gelar_belakang",
  "no_hp",
  "tgl_masuk_pertama",
] as const;

const KOLOM_PROFIL = [
  "jenis_kelamin",
  "tempat_lahir",
  "tgl_lahir",
  "agama",
  "status_pernikahan",
  "golongan_darah",
  "kewarganegaraan",
  "email_pribadi",
] as const;

const AGAMA = ["Islam", "Kristen", "Katolik", "Hindu", "Buddha", "Konghucu"];
const STATUS_NIKAH = ["Belum Menikah", "Menikah", "Cerai Hidup", "Cerai Mati"];
const GOLONGAN_DARAH = ["A", "B", "AB", "O"];
const KEWARGANEGARAAN = ["WNI", "WNA"];

const pilihan = (daftar: string[], nilai: string) =>
  nilai && !daftar.includes(nilai) ? [...daftar, nilai] : daftar;

const salin = (sumber: object, kolom: readonly string[]): Isian => {
  const hasil: Isian = {};
  const s = sumber as Record<string, unknown>;

  for (const k of kolom) {
    const v = s[k];

    hasil[k] = v === null || v === undefined ? "" : String(v);
  }

  return hasil;
};

const selisih = (awal: Isian, baru: Isian, kolom: readonly string[]): Muatan => {
  const hasil: Muatan = {};

  for (const k of kolom) {
    const a = (awal[k] ?? "").trim();
    const b = (baru[k] ?? "").trim();

    if (a !== b) hasil[k] = b === "" ? null : b;
  }

  return hasil;
};

export default function DialogDataDiri({ detail, onTutup, onSelesai }: Props) {
  const [awalUmum, setAwalUmum] = useState<Isian>(() => salin(detail.umum, KOLOM_UMUM));
  const [awalProfil, setAwalProfil] = useState<Isian>(() =>
    detail.profil ? salin(detail.profil, KOLOM_PROFIL) : salin({}, KOLOM_PROFIL),
  );

  const [umum, setUmum] = useState<Isian>(awalUmum);
  const [profil, setProfil] = useState<Isian>(awalProfil);
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);
  const [umumTersimpan, setUmumTersimpan] = useState(false);

  const u = (k: string, v: string) => setUmum((l) => ({ ...l, [k]: v }));
  const p = (k: string, v: string) => setProfil((l) => ({ ...l, [k]: v }));

  const kirim = async () => {
    if (umum.nomor_induk.trim() === "") return setPesan("Nomor induk wajib diisi");
    if (umum.nama_lengkap.trim() === "") return setPesan("Nama lengkap wajib diisi");

    const dataUmum = selisih(awalUmum, umum, KOLOM_UMUM);
    const dataProfil = selisih(awalProfil, profil, KOLOM_PROFIL);

    if (Object.keys(dataUmum).length === 0 && Object.keys(dataProfil).length === 0) {
      return setPesan("Tidak ada perubahan data");
    }

    setPesan(null);
    setMengirim(true);

    let umumSelesai = umumTersimpan;

    try {
      if (Object.keys(dataUmum).length > 0) {
        await ubahDataUmum(detail.umum.kd_karyawan, dataUmum);

        umumSelesai = true;
        setUmumTersimpan(true);
        setAwalUmum(umum);
      }

      if (Object.keys(dataProfil).length > 0) {
        await ubahProfil(detail.umum.kd_karyawan, dataProfil);
        setAwalProfil(profil);
      }

      toast.success("Perubahan disimpan");
      onSelesai(umumSelesai);
    } catch (error) {
      const alasan = getErrorMessage(error, "Data gagal disimpan");
      setPesan(
        umumSelesai
          ? `Data umum sudah tersimpan, tetapi data diri lainnya gagal: ${alasan}`
          : alasan,
      );
      setMengirim(false);
    }
  };

  const hariIni = todayLocal();

  return (
    <Modal
      judul="Ubah data diri"
      onTutup={() => (umumTersimpan ? onSelesai(true) : onTutup())}
      terkunci={mengirim}
      footer={
        <>
          <button
            type="button"
            onClick={() => (umumTersimpan ? onSelesai(true) : onTutup())}
            disabled={mengirim}
            className={tombolBatal}
          >
            {umumTersimpan ? "Tutup" : "Batal"}
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Simpan
          </button>
        </>
      }
    >
      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="Nomor induk" wajib hint="Harus unik.">
          <input
            className={`${inputCls} uppercase`}
            value={umum.nomor_induk}
            maxLength={40}
            onChange={kapitalkan((v) => u("nomor_induk", v))}
          />
        </Field>

        <Field label="Nama lengkap" wajib>
          <input
            className={`${inputCls} uppercase`}
            value={umum.nama_lengkap}
            maxLength={150}
            onChange={kapitalkan((v) => u("nama_lengkap", v))}
          />
        </Field>

        <Field label="Nama panggilan">
          <input
            className={`${inputCls} uppercase`}
            value={umum.nama_panggilan}
            maxLength={60}
            onChange={kapitalkan((v) => u("nama_panggilan", v))}
          />
        </Field>

        <Field label="Nomor HP" hint="Angka saja, contoh: 081234567890">
          <input
            className={inputCls}
            inputMode="numeric"
            value={umum.no_hp}
            maxLength={15}
            onChange={(e) => u("no_hp", e.target.value.replace(/\D/g, "").slice(0, 15))}
          />
        </Field>

        <Field label="Gelar depan" hint="Ditulis apa adanya, mis. Ir. atau Dr.">
          <input
            data-tanpa-kapital
            className={inputCls}
            value={umum.gelar_depan}
            maxLength={30}
            onChange={(e) => u("gelar_depan", e.target.value)}
          />
        </Field>

        <Field label="Gelar belakang" hint="Ditulis apa adanya, mis. S.Kom. atau M.M.">
          <input
            data-tanpa-kapital
            className={inputCls}
            value={umum.gelar_belakang}
            maxLength={30}
            onChange={(e) => u("gelar_belakang", e.target.value)}
          />
        </Field>

        <Field label="Tanggal masuk pertama" hint="Tanggal pertama kali bergabung.">
          <InputTanggal
            value={umum.tgl_masuk_pertama}
            onChange={(v) => u("tgl_masuk_pertama", v)}
          />
        </Field>

        <div className="hidden sm:block" />

        <Field label="Jenis kelamin">
          <select
            className={inputCls}
            value={profil.jenis_kelamin}
            onChange={(e) => p("jenis_kelamin", e.target.value)}
          >
            <option value="">Pilih jenis kelamin</option>
            <option value="L">LAKI-LAKI</option>
            <option value="P">PEREMPUAN</option>
          </select>
        </Field>

        <Field label="Golongan darah">
          <select
            className={inputCls}
            value={profil.golongan_darah}
            onChange={(e) => p("golongan_darah", e.target.value)}
          >
            <option value="">Pilih golongan darah</option>
            {pilihan(GOLONGAN_DARAH, profil.golongan_darah).map((g) => (
              <option key={g} value={g}>
                {g}
              </option>
            ))}
          </select>
        </Field>

        <Field label="Tempat lahir">
          <TempatLahirSelect value={profil.tempat_lahir} onChange={(v) => p("tempat_lahir", v)} />
        </Field>

        <Field label="Tanggal lahir" hint="Ketik hh/bb/tttt atau pilih dari kalender.">
          <InputTanggal
            value={profil.tgl_lahir}
            max={hariIni}
            bukaDi="1995-01-01"
            onChange={(v) => p("tgl_lahir", v)}
          />
        </Field>

        <Field label="Agama">
          <select
            className={inputCls}
            value={profil.agama}
            onChange={(e) => p("agama", e.target.value)}
          >
            <option value="">Pilih agama</option>
            {pilihan(AGAMA, profil.agama).map((a) => (
              <option key={a} value={a}>
                {a.toUpperCase()}
              </option>
            ))}
          </select>
        </Field>

        <Field label="Status pernikahan">
          <select
            className={inputCls}
            value={profil.status_pernikahan}
            onChange={(e) => p("status_pernikahan", e.target.value)}
          >
            <option value="">Pilih status</option>
            {pilihan(STATUS_NIKAH, profil.status_pernikahan).map((s) => (
              <option key={s} value={s}>
                {s.toUpperCase()}
              </option>
            ))}
          </select>
        </Field>

        <Field label="Kewarganegaraan">
          <select
            className={inputCls}
            value={profil.kewarganegaraan}
            onChange={(e) => p("kewarganegaraan", e.target.value)}
          >
            <option value="">Pilih kewarganegaraan</option>
            {pilihan(KEWARGANEGARAAN, profil.kewarganegaraan).map((k) => (
              <option key={k} value={k}>
                {k}
              </option>
            ))}
          </select>
        </Field>

        <Field label="Email pribadi">
          <input
            type="email"
            data-tanpa-kapital
            className={inputCls}
            value={profil.email_pribadi}
            maxLength={150}
            onChange={(e) => p("email_pribadi", e.target.value)}
          />
        </Field>
      </div>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
