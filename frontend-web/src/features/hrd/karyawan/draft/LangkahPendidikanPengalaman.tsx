import type { DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import { todayLocal } from "@/src/lib/format";
import DaftarBaris from "./DaftarBaris";
import { Field, inputCls } from "./FieldDraft";
import { useOpsiDataPribadi } from "./useOpsiDataPribadi";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

const teks = (b: Isian, k: string) => (b[k] as string | null | undefined) ?? "";

function FormPendidikan({
  baris,
  ubah,
}: {
  baris: Isian;
  ubah: (k: string, v: string | null) => void;
}) {
  const { opsi, memuat, galat } = useOpsiDataPribadi();

  const tahun = (k: string, v: string) => ubah(k, v.replace(/\D/g, "").slice(0, 4));

  const masuk = teks(baris, "tahun_masuk");
  const lulus = teks(baris, "tahun_lulus");
  const terbalik = masuk.length === 4 && lulus.length === 4 && Number(lulus) < Number(masuk);

  return (
    <div className="grid gap-4 md:grid-cols-2">
      <Field
        label="Jenjang"
        wajib
        hint={galat ? "Daftar jenjang gagal dimuat. Muat ulang halaman." : undefined}
      >
        <select
          className={inputCls}
          value={teks(baris, "kd_jenjang")}
          disabled={memuat}
          onChange={(e) => ubah("kd_jenjang", e.target.value)}
        >
          <option value="">{memuat ? "Memuat..." : "Pilih jenjang"}</option>
          {opsi?.jenjang.map((j) => (
            <option key={j.kd_jenjang} value={j.kd_jenjang}>
              {j.nama}
            </option>
          ))}
        </select>
      </Field>

      <Field label="Nama institusi" wajib>
        <input
          className={inputCls}
          value={teks(baris, "nama_institusi")}
          maxLength={200}
          onChange={(e) => ubah("nama_institusi", e.target.value)}
        />
      </Field>

      <Field label="Jurusan">
        <input
          className={inputCls}
          value={teks(baris, "jurusan")}
          maxLength={150}
          onChange={(e) => ubah("jurusan", e.target.value)}
        />
      </Field>

      <Field label="Nilai akhir" hint="Misalnya IPK 3.50 atau rata-rata 85.">
        <input
          className={inputCls}
          value={teks(baris, "nilai_akhir")}
          maxLength={20}
          onChange={(e) => ubah("nilai_akhir", e.target.value)}
        />
      </Field>

      <Field label="Tahun masuk">
        <input
          className={inputCls}
          inputMode="numeric"
          placeholder="2015"
          value={masuk}
          onChange={(e) => tahun("tahun_masuk", e.target.value)}
        />
      </Field>

      <Field label="Tahun lulus">
        <input
          className={inputCls}
          inputMode="numeric"
          placeholder="2019"
          value={lulus}
          onChange={(e) => tahun("tahun_lulus", e.target.value)}
        />
      </Field>

      {terbalik && (
        <p className="text-sm text-amber-700 md:col-span-2">
          Tahun lulus tidak boleh sebelum tahun masuk.
        </p>
      )}

      <Field label="Nomor ijazah">
        <input
          className={inputCls}
          value={teks(baris, "no_ijazah")}
          maxLength={100}
          onChange={(e) => ubah("no_ijazah", e.target.value)}
        />
      </Field>
    </div>
  );
}

function FormPengalaman({
  baris,
  ubah,
}: {
  baris: Isian;
  ubah: (k: string, v: string | null) => void;
}) {
  const hariIni = todayLocal();
  const mulai = teks(baris, "tgl_mulai");
  const selesai = teks(baris, "tgl_selesai");

  return (
    <div className="grid gap-4 md:grid-cols-2">
      <Field label="Nama perusahaan" wajib>
        <input
          className={inputCls}
          value={teks(baris, "nama_perusahaan")}
          maxLength={200}
          onChange={(e) => ubah("nama_perusahaan", e.target.value)}
        />
      </Field>

      <Field label="Jabatan">
        <input
          className={inputCls}
          value={teks(baris, "jabatan")}
          maxLength={150}
          onChange={(e) => ubah("jabatan", e.target.value)}
        />
      </Field>

      <Field label="Tanggal mulai">
        <input
          type="date"
          className={inputCls}
          max={hariIni}
          value={mulai}
          onChange={(e) => ubah("tgl_mulai", e.target.value)}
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
        <input
          type="date"
          className={inputCls}
          min={mulai || undefined}
          max={hariIni}
          value={selesai}
          onChange={(e) => ubah("tgl_selesai", e.target.value)}
        />
      </Field>

      <Field label="Alasan keluar">
        <textarea
          className={`${inputCls} min-h-20`}
          value={teks(baris, "alasan_keluar")}
          maxLength={1000}
          onChange={(e) => ubah("alasan_keluar", e.target.value)}
        />
      </Field>

      <Field label="Keterangan">
        <textarea
          className={`${inputCls} min-h-20`}
          value={teks(baris, "keterangan")}
          maxLength={1000}
          onChange={(e) => ubah("keterangan", e.target.value)}
        />
      </Field>
    </div>
  );
}

export default function LangkahPendidikanPengalaman({ data, ubahData }: Props) {
  const { opsi } = useOpsiDataPribadi();

  const namaJenjang = (kd: string) => opsi?.jenjang.find((j) => j.kd_jenjang === kd)?.nama ?? "";

  return (
    <div className="space-y-8">
      <section className="space-y-5">
        <div>
          <h2 className="text-lg font-semibold text-gray-800">Pendidikan</h2>
          <p className="mt-1 text-sm text-gray-500">
            Boleh dikosongkan. Tambahkan satu baris untuk tiap jenjang pendidikan. Baris yang
            dibiarkan kosong diabaikan saat disimpan.
          </p>
        </div>

        <DaftarBaris
          nama="Pendidikan"
          baris={data.pendidikan ?? []}
          onChange={(b) => ubahData((lama) => ({ ...lama, pendidikan: b }))}
          ringkasan={(b) =>
            [namaJenjang(teks(b, "kd_jenjang")), teks(b, "nama_institusi")]
              .filter(Boolean)
              .join(" · ")
          }
          kosong="Belum ada riwayat pendidikan. Klik “Tambah pendidikan” bila ingin mengisinya sekarang."
          renderBaris={(b, ubah) => <FormPendidikan baris={b} ubah={ubah} />}
        />
      </section>

      <section className="space-y-5 border-t border-gray-100 pt-6">
        <div>
          <h2 className="text-lg font-semibold text-gray-800">Pengalaman kerja</h2>
          <p className="mt-1 text-sm text-gray-500">
            Pengalaman di perusahaan sebelumnya. Boleh dikosongkan.
          </p>
        </div>

        <DaftarBaris
          nama="Pengalaman kerja"
          baris={data.pengalaman ?? []}
          onChange={(b) => ubahData((lama) => ({ ...lama, pengalaman: b }))}
          ringkasan={(b) =>
            [teks(b, "nama_perusahaan"), teks(b, "jabatan")].filter(Boolean).join(" · ")
          }
          kosong="Belum ada pengalaman kerja. Klik “Tambah pengalaman kerja” bila ingin mengisinya sekarang."
          renderBaris={(b, ubah) => <FormPengalaman baris={b} ubah={ubah} />}
        />
      </section>
    </div>
  );
}
