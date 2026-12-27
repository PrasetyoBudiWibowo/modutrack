"use client";

import { todayLocal } from "@/src/lib/format";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import type { LevelWilayah } from "@/service/hrd/karyawanReferensiService";
import { Field, inputCls } from "../draft/FieldDraft";
import PilihSelect from "../draft/PilihSelect";
import TempatLahirSelect from "../draft/TempatLahirSelect";
import { useOpsiDataPribadi } from "../draft/useOpsiDataPribadi";
import { useWilayah } from "../draft/useWilayah";
import { kapitalkan } from "./komponenKontrak";

export type Isian = Record<string, string>;

export type PropsForm = {
  nilai: Isian;
  ubah: (k: string, v: string) => void;
  ubahBanyak: (p: Isian) => void;
  mode: "tambah" | "ubah";
};

const teks = (b: Isian, k: string) => b[k] ?? "";

export const KOLOM_WILAYAH = [
  "kd_provinsi",
  "kd_kabupaten_kota",
  "kd_kecamatan",
  "mode_desa",
  "kd_village",
  "nama_desa_manual",
] as const;

const WILAYAH_KOSONG: Isian = {
  kd_provinsi: "",
  kd_kabupaten_kota: "",
  kd_kecamatan: "",
  mode_desa: "",
  kd_village: "",
  nama_desa_manual: "",
};

const hanyaAngka = (v: string, maks: number) => v.replace(/\D/g, "").slice(0, maks);

const JENIS_ALAMAT = [
  { nilai: "KTP", label: "Sesuai KTP" },
  { nilai: "DOMISILI", label: "Domisili" },
  { nilai: "LAINNYA", label: "Lainnya" },
];

function SelectWilayah({
  label,
  level,
  induk,
  nilai,
  onPilih,
  placeholder,
}: {
  label: string;
  level: LevelWilayah;
  induk: string;
  nilai: string;
  onPilih: (v: string) => void;
  placeholder: string;
}) {
  const { data, memuat, galat } = useWilayah(level, induk);
  const nonaktif = level !== "provinsi" && induk === "";

  return (
    <Field label={label} hint={galat ? "Daftar gagal dimuat. Tutup lalu buka lagi." : undefined}>
      <PilihSelect
        options={data.map((o) => ({ value: o.id, label: o.nama }))}
        value={nilai}
        loading={memuat}
        disabled={nonaktif || memuat}
        placeholder={memuat ? "Memuat..." : placeholder}
        onChange={onPilih}
      />
    </Field>
  );
}

export function FormAlamat({
  nilai,
  ubah,
  ubahBanyak,
  mode,
  jenisTerpakai,
  alamatKtp,
}: PropsForm & { jenisTerpakai: Set<string>; alamatKtp: Isian | null }) {
  const prov = teks(nilai, "kd_provinsi");
  const kota = teks(nilai, "kd_kabupaten_kota");
  const kec = teks(nilai, "kd_kecamatan");
  const modeDesa = teks(nilai, "mode_desa") || "PILIH";
  const jenis = teks(nilai, "jenis");

  return (
    <div className="space-y-4">
      <div className="grid gap-4 sm:grid-cols-2">
        <Field
          label="Jenis alamat"
          wajib
          hint={
            mode === "ubah"
              ? "Jenis tidak bisa diubah. Tambahkan alamat baru bila perlu jenis lain."
              : "Satu jenis hanya boleh satu alamat."
          }
        >
          <select
            className={inputCls}
            value={jenis}
            disabled={mode === "ubah"}
            onChange={(e) => ubah("jenis", e.target.value)}
          >
            <option value="">Pilih jenis alamat</option>
            {JENIS_ALAMAT.map((j) => {
              const dipakai = jenisTerpakai.has(j.nilai) && jenis !== j.nilai;

              return (
                <option key={j.nilai} value={j.nilai} disabled={dipakai}>
                  {j.label}
                  {dipakai ? " (sudah dipakai)" : ""}
                </option>
              );
            })}
          </select>
        </Field>

        {mode === "tambah" && jenis === "DOMISILI" && alamatKtp && (
          <div className="flex items-end">
            <button
              type="button"
              onClick={() =>
                ubahBanyak({
                  alamat: teks(alamatKtp, "alamat"),
                  rt: teks(alamatKtp, "rt"),
                  rw: teks(alamatKtp, "rw"),
                  kode_pos: teks(alamatKtp, "kode_pos"),
                  kd_provinsi: teks(alamatKtp, "kd_provinsi"),
                  kd_kabupaten_kota: teks(alamatKtp, "kd_kabupaten_kota"),
                  kd_kecamatan: teks(alamatKtp, "kd_kecamatan"),
                  mode_desa: teks(alamatKtp, "mode_desa"),
                  kd_village: teks(alamatKtp, "kd_village"),
                  nama_desa_manual: teks(alamatKtp, "nama_desa_manual"),
                })
              }
              className="rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium
                text-gray-700 transition hover:bg-yellow-100"
            >
              Samakan dengan alamat KTP
            </button>
          </div>
        )}
      </div>

      <Field label="Alamat" wajib hint="Jalan, nomor, gedung, dan sebagainya.">
        <textarea
          className={`${inputCls} min-h-20 uppercase`}
          value={teks(nilai, "alamat")}
          maxLength={500}
          onChange={kapitalkan((v) => ubah("alamat", v))}
        />
      </Field>

      <div className="grid gap-4 sm:grid-cols-3">
        <Field label="RT">
          <input
            className={inputCls}
            inputMode="numeric"
            value={teks(nilai, "rt")}
            onChange={(e) => ubah("rt", hanyaAngka(e.target.value, 5))}
          />
        </Field>

        <Field label="RW">
          <input
            className={inputCls}
            inputMode="numeric"
            value={teks(nilai, "rw")}
            onChange={(e) => ubah("rw", hanyaAngka(e.target.value, 5))}
          />
        </Field>

        <Field label="Kode pos" hint="5 digit.">
          <input
            className={inputCls}
            inputMode="numeric"
            value={teks(nilai, "kode_pos")}
            onChange={(e) => ubah("kode_pos", hanyaAngka(e.target.value, 5))}
          />
        </Field>
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <SelectWilayah
          label="Provinsi"
          level="provinsi"
          induk=""
          nilai={prov}
          placeholder="Pilih provinsi"
          onPilih={(v) => ubahBanyak({ ...WILAYAH_KOSONG, kd_provinsi: v })}
        />

        <SelectWilayah
          label="Kabupaten/Kota"
          level="kota"
          induk={prov}
          nilai={kota}
          placeholder="Pilih kabupaten/kota"
          onPilih={(v) =>
            ubahBanyak({ ...WILAYAH_KOSONG, kd_provinsi: prov, kd_kabupaten_kota: v })
          }
        />

        <SelectWilayah
          label="Kecamatan"
          level="kecamatan"
          induk={kota}
          nilai={kec}
          placeholder="Pilih kecamatan"
          onPilih={(v) =>
            ubahBanyak({
              ...WILAYAH_KOSONG,
              kd_provinsi: prov,
              kd_kabupaten_kota: kota,
              kd_kecamatan: v,
            })
          }
        />

        <div className="space-y-2">
          {modeDesa === "PILIH" ? (
            <SelectWilayah
              label="Desa/Kelurahan"
              level="desa"
              induk={kec}
              nilai={teks(nilai, "kd_village")}
              placeholder="Pilih desa/kelurahan"
              onPilih={(v) =>
                ubahBanyak({
                  mode_desa: v ? "PILIH" : "",
                  kd_village: v,
                  nama_desa_manual: "",
                })
              }
            />
          ) : (
            <Field label="Desa/Kelurahan (ketik manual)">
              <input
                className={`${inputCls} uppercase`}
                value={teks(nilai, "nama_desa_manual")}
                maxLength={150}
                onChange={kapitalkan((v) =>
                  ubahBanyak({ mode_desa: "MANUAL", kd_village: "", nama_desa_manual: v }),
                )}
              />
            </Field>
          )}

          <button
            type="button"
            disabled={kec === ""}
            onClick={() =>
              modeDesa === "PILIH"
                ? ubahBanyak({ mode_desa: "MANUAL", kd_village: "" })
                : ubahBanyak({ mode_desa: "PILIH", nama_desa_manual: "" })
            }
            className="text-xs font-medium text-blue-600 transition hover:underline
              disabled:cursor-not-allowed disabled:text-gray-400 disabled:no-underline"
          >
            {modeDesa === "PILIH" ? "Desa tidak ada di daftar? Ketik manual" : "Pilih dari daftar"}
          </button>
        </div>
      </div>
    </div>
  );
}

export function FormKeluarga({ nilai, ubah }: PropsForm) {
  const { opsi, memuat, galat } = useOpsiDataPribadi();

  const darurat = teks(nilai, "kontak_darurat") === "YA";
  const tanpaHp = darurat && teks(nilai, "no_hp").trim() === "";

  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Field
        label="Hubungan"
        wajib
        hint={galat ? "Daftar hubungan gagal dimuat. Tutup lalu buka lagi." : undefined}
      >
        <PilihSelect
          options={(opsi?.hubungan ?? []).map((h) => ({ value: h.kd_hubungan, label: h.nama }))}
          value={teks(nilai, "kd_hubungan")}
          loading={memuat}
          disabled={memuat}
          placeholder={memuat ? "Memuat..." : "Pilih hubungan"}
          onChange={(v) => ubah("kd_hubungan", v)}
        />
      </Field>

      <Field label="Nama" wajib>
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "nama")}
          maxLength={150}
          onChange={kapitalkan((v) => ubah("nama", v))}
        />
      </Field>

      <Field label="Jenis kelamin">
        <select
          className={inputCls}
          value={teks(nilai, "jenis_kelamin")}
          onChange={(e) => ubah("jenis_kelamin", e.target.value)}
        >
          <option value="">Pilih jenis kelamin</option>
          <option value="L">LAKI-LAKI</option>
          <option value="P">PEREMPUAN</option>
        </select>
      </Field>

      <Field label="Pekerjaan" hint="Tidak ada yang cocok? Pilih LAINNYA.">
        <PilihSelect
          options={(opsi?.pekerjaan ?? []).map((k) => ({ value: k.kd_pekerjaan, label: k.nama }))}
          value={teks(nilai, "kd_pekerjaan")}
          loading={memuat}
          disabled={memuat}
          placeholder={memuat ? "Memuat..." : "Pilih pekerjaan"}
          onChange={(v) => ubah("kd_pekerjaan", v)}
        />
      </Field>

      <Field label="Tempat lahir">
        <TempatLahirSelect
          value={teks(nilai, "tempat_lahir")}
          onChange={(v) => ubah("tempat_lahir", v)}
        />
      </Field>

      <Field label="Tanggal lahir" hint="Ketik hh/bb/tttt atau pilih dari kalender.">
        <InputTanggal
          value={teks(nilai, "tgl_lahir")}
          max={todayLocal()}
          bukaDi="1990-01-01"
          onChange={(v) => ubah("tgl_lahir", v)}
        />
      </Field>

      <Field label="Nomor HP" hint="Angka saja, contoh: 081234567890">
        <input
          className={inputCls}
          inputMode="numeric"
          value={teks(nilai, "no_hp")}
          maxLength={15}
          onChange={(e) => ubah("no_hp", hanyaAngka(e.target.value, 15))}
        />
      </Field>

      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="Tanggungan" hint="Ditanggung karyawan?">
          <select
            className={inputCls}
            value={teks(nilai, "tanggungan") || "TIDAK"}
            onChange={(e) => ubah("tanggungan", e.target.value)}
          >
            <option value="TIDAK">Tidak</option>
            <option value="YA">Ya</option>
          </select>
        </Field>

        <Field label="Kontak darurat" hint="Dihubungi saat darurat?">
          <select
            className={inputCls}
            value={teks(nilai, "kontak_darurat") || "TIDAK"}
            onChange={(e) => ubah("kontak_darurat", e.target.value)}
          >
            <option value="TIDAK">Tidak</option>
            <option value="YA">Ya</option>
          </select>
        </Field>
      </div>

      {tanpaHp && (
        <p className="text-sm text-amber-700 sm:col-span-2">
          Kontak darurat wajib punya nomor HP. Isi nomor HP di atas.
        </p>
      )}
    </div>
  );
}

export function FormRekening({
  nilai,
  ubah,
  mode,
  noRekeningSamar,
  rekeningPertama,
  sudahUtama,
}: PropsForm & {
  noRekeningSamar: string | null;
  rekeningPertama: boolean;
  sudahUtama: boolean;
}) {
  const { opsi, memuat, galat } = useOpsiDataPribadi();
  const utama = teks(nilai, "utama") === "YA";

  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Field
        label="Bank"
        wajib
        hint={galat ? "Daftar bank gagal dimuat. Tutup lalu buka lagi." : undefined}
      >
        <PilihSelect
          options={(opsi?.bank ?? []).map((b) => ({ value: b.kd_bank, label: b.nama }))}
          value={teks(nilai, "kd_bank")}
          loading={memuat}
          disabled={memuat}
          placeholder={memuat ? "Memuat..." : "Pilih bank"}
          onChange={(v) => ubah("kd_bank", v)}
        />
      </Field>

      <Field
        label="Nomor rekening"
        wajib={mode === "tambah"}
        hint={
          mode === "ubah"
            ? `Saat ini ${noRekeningSamar ?? "-"}. Kosongkan bila nomornya tidak diubah.`
            : "Angka saja, 5 sampai 30 digit."
        }
      >
        <input
          className={inputCls}
          inputMode="numeric"
          value={teks(nilai, "no_rekening")}
          onChange={(e) => ubah("no_rekening", hanyaAngka(e.target.value, 30))}
        />
      </Field>

      <Field label="Atas nama" wajib hint="Sesuai buku tabungan.">
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "atas_nama")}
          maxLength={150}
          onChange={kapitalkan((v) => ubah("atas_nama", v))}
        />
      </Field>

      <Field label="Cabang bank">
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "cabang_bank")}
          maxLength={150}
          onChange={kapitalkan((v) => ubah("cabang_bank", v))}
        />
      </Field>

      <div className="sm:col-span-2">
        <label className="flex items-center gap-2 text-sm text-gray-700">
          <input
            type="checkbox"
            className="h-4 w-4 rounded border-gray-300"
            checked={utama || rekeningPertama}
            disabled={rekeningPertama || (mode === "ubah" && sudahUtama)}
            onChange={(e) => ubah("utama", e.target.checked ? "YA" : "TIDAK")}
          />
          <span>Rekening utama (untuk pembayaran gaji)</span>
        </label>

        <p className="mt-1 text-xs text-gray-500">
          {rekeningPertama
            ? "Rekening pertama otomatis menjadi utama."
            : mode === "ubah" && sudahUtama
              ? "Ini rekening utama. Untuk memindahkannya, jadikan rekening lain sebagai utama."
              : "Bila dicentang, rekening utama yang lama otomatis dilepas."}
        </p>
      </div>
    </div>
  );
}

const nilaiAngka = (v: string) => {
  const bersih = v.replace(/,/g, ".").replace(/[^0-9.]/g, "");
  const [depan, ...sisa] = bersih.split(".");

  return sisa.length ? `${depan}.${sisa.join("")}` : depan;
};

export function FormPendidikan({ nilai, ubah }: PropsForm) {
  const { opsi, memuat, galat } = useOpsiDataPribadi();

  const masuk = teks(nilai, "tahun_masuk");
  const lulus = teks(nilai, "tahun_lulus");
  const terbalik = masuk.length === 4 && lulus.length === 4 && Number(lulus) < Number(masuk);

  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Field
        label="Jenjang"
        wajib
        hint={galat ? "Daftar jenjang gagal dimuat. Tutup lalu buka lagi." : undefined}
      >
        <PilihSelect
          options={(opsi?.jenjang ?? []).map((j) => ({ value: j.kd_jenjang, label: j.nama }))}
          value={teks(nilai, "kd_jenjang")}
          loading={memuat}
          disabled={memuat}
          placeholder={memuat ? "Memuat..." : "Pilih jenjang"}
          onChange={(v) => ubah("kd_jenjang", v)}
        />
      </Field>

      <Field label="Nama institusi" wajib>
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "nama_institusi")}
          maxLength={200}
          onChange={kapitalkan((v) => ubah("nama_institusi", v))}
        />
      </Field>

      <Field label="Jurusan">
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "jurusan")}
          maxLength={150}
          onChange={kapitalkan((v) => ubah("jurusan", v))}
        />
      </Field>

      <Field label="Nilai akhir" hint="Angka saja, misalnya IPK 3.50 atau rata-rata 85.">
        <input
          className={inputCls}
          inputMode="decimal"
          value={teks(nilai, "nilai_akhir")}
          maxLength={6}
          onChange={(e) => ubah("nilai_akhir", nilaiAngka(e.target.value))}
        />
      </Field>

      <Field label="Tahun masuk">
        <input
          className={inputCls}
          inputMode="numeric"
          placeholder="2015"
          value={masuk}
          onChange={(e) => ubah("tahun_masuk", hanyaAngka(e.target.value, 4))}
        />
      </Field>

      <Field label="Tahun lulus">
        <input
          className={inputCls}
          inputMode="numeric"
          placeholder="2019"
          value={lulus}
          onChange={(e) => ubah("tahun_lulus", hanyaAngka(e.target.value, 4))}
        />
      </Field>

      {terbalik && (
        <p className="text-sm text-amber-700 sm:col-span-2">
          Tahun lulus tidak boleh sebelum tahun masuk.
        </p>
      )}

      <Field label="Nomor ijazah">
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "no_ijazah")}
          maxLength={100}
          onChange={kapitalkan((v) => ubah("no_ijazah", v))}
        />
      </Field>
    </div>
  );
}

export function FormPengalaman({ nilai, ubah }: PropsForm) {
  const hariIni = todayLocal();
  const mulai = teks(nilai, "tgl_mulai");
  const selesai = teks(nilai, "tgl_selesai");

  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Field label="Nama perusahaan" wajib>
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "nama_perusahaan")}
          maxLength={200}
          onChange={kapitalkan((v) => ubah("nama_perusahaan", v))}
        />
      </Field>

      <Field label="Jabatan">
        <input
          className={`${inputCls} uppercase`}
          value={teks(nilai, "jabatan")}
          maxLength={150}
          onChange={kapitalkan((v) => ubah("jabatan", v))}
        />
      </Field>

      <Field label="Tanggal mulai">
        <InputTanggal
          max={hariIni}
          bukaDi="2015-01-01"
          value={mulai}
          onChange={(v) => ubah("tgl_mulai", v)}
        />
      </Field>

      <Field
        label="Tanggal selesai"
        hint={
          selesai && !mulai
            ? "Isi tanggal mulai lebih dulu."
            : "Kosongkan bila masih bekerja di sana."
        }
      >
        <InputTanggal
          min={mulai || undefined}
          max={hariIni}
          bukaDi={mulai || "2020-01-01"}
          value={selesai}
          onChange={(v) => ubah("tgl_selesai", v)}
        />
      </Field>

      <Field label="Alasan keluar">
        <textarea
          className={`${inputCls} min-h-20 uppercase`}
          value={teks(nilai, "alasan_keluar")}
          maxLength={1000}
          onChange={kapitalkan((v) => ubah("alasan_keluar", v))}
        />
      </Field>

      <Field label="Keterangan">
        <textarea
          className={`${inputCls} min-h-20 uppercase`}
          value={teks(nilai, "keterangan")}
          maxLength={1000}
          onChange={kapitalkan((v) => ubah("keterangan", v))}
        />
      </Field>
    </div>
  );
}
