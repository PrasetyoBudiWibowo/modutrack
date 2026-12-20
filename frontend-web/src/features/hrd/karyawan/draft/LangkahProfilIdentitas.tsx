import type { BagianTunggal, DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import { Field, inputCls } from "./FieldDraft";
import NpwpInput from "./NpwpInput";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

const AGAMA = ["Islam", "Kristen", "Katolik", "Hindu", "Buddha", "Konghucu"];
const STATUS_NIKAH = ["Belum Menikah", "Menikah", "Cerai Hidup", "Cerai Mati"];
const GOLONGAN_DARAH = ["A", "B", "AB", "O"];

export default function LangkahProfilIdentitas({ data, ubahData }: Props) {
  const profil: Isian = data.profil ?? {};
  const identitas: Isian = data.identitas ?? {};

  const isi = (bagian: Extract<BagianTunggal, "profil" | "identitas">, k: string, v: string) =>
    ubahData((lama) => ({ ...lama, [bagian]: { ...(lama[bagian] ?? {}), [k]: v } }));

  const p = (k: string) => (profil[k] as string | null | undefined) ?? "";
  const i = (k: string) => (identitas[k] as string | null | undefined) ?? "";

  const angka = (k: string, v: string, maks: number) =>
    isi("identitas", k, v.replace(/\D/g, "").slice(0, maks));

  const pilihan = (daftar: string[], nilai: string) =>
    nilai && !daftar.includes(nilai) ? [...daftar, nilai] : daftar;

  return (
    <div className="space-y-8">
      <section className="space-y-5">
        <div>
          <h2 className="text-lg font-semibold text-gray-800">Profil</h2>
          <p className="mt-1 text-sm text-gray-500">Semua isian pada bagian ini opsional.</p>
        </div>

        <div className="grid gap-4 md:grid-cols-2">
          <Field label="Jenis kelamin">
            <select
              className={inputCls}
              value={p("jenis_kelamin")}
              onChange={(e) => isi("profil", "jenis_kelamin", e.target.value)}
            >
              <option value="">Pilih jenis kelamin</option>
              <option value="L">Laki-laki</option>
              <option value="P">Perempuan</option>
            </select>
          </Field>

          <Field label="Golongan darah">
            <select
              className={inputCls}
              value={p("golongan_darah")}
              onChange={(e) => isi("profil", "golongan_darah", e.target.value)}
            >
              <option value="">Pilih golongan darah</option>
              {GOLONGAN_DARAH.map((g) => (
                <option key={g} value={g}>
                  {g}
                </option>
              ))}
            </select>
          </Field>

          <Field label="Tempat lahir">
            <input
              className={inputCls}
              value={p("tempat_lahir")}
              maxLength={100}
              onChange={(e) => isi("profil", "tempat_lahir", e.target.value)}
            />
          </Field>

          <Field label="Tanggal lahir">
            <input
              type="date"
              className={inputCls}
              value={p("tgl_lahir")}
              onChange={(e) => isi("profil", "tgl_lahir", e.target.value)}
            />
          </Field>

          <Field label="Agama">
            <select
              className={inputCls}
              value={p("agama")}
              onChange={(e) => isi("profil", "agama", e.target.value)}
            >
              <option value="">Pilih agama</option>
              {pilihan(AGAMA, p("agama")).map((a) => (
                <option key={a} value={a}>
                  {a}
                </option>
              ))}
            </select>
          </Field>

          <Field label="Status pernikahan">
            <select
              className={inputCls}
              value={p("status_pernikahan")}
              onChange={(e) => isi("profil", "status_pernikahan", e.target.value)}
            >
              <option value="">Pilih status</option>
              {pilihan(STATUS_NIKAH, p("status_pernikahan")).map((s) => (
                <option key={s} value={s}>
                  {s}
                </option>
              ))}
            </select>
          </Field>

          <Field label="Kewarganegaraan">
            <input
              className={inputCls}
              value={p("kewarganegaraan")}
              maxLength={60}
              placeholder="Contoh: Indonesia"
              onChange={(e) => isi("profil", "kewarganegaraan", e.target.value)}
            />
          </Field>

          <Field label="Email pribadi">
            <input
              type="email"
              className={inputCls}
              value={p("email_pribadi")}
              maxLength={150}
              onChange={(e) => isi("profil", "email_pribadi", e.target.value)}
            />
          </Field>
        </div>
      </section>

      <section className="space-y-5 border-t border-gray-100 pt-6">
        <div>
          <h2 className="text-lg font-semibold text-gray-800">Identitas</h2>
          <p className="mt-1 text-sm text-gray-500">
            Nomor identitas disimpan terenkripsi dan disamarkan saat ditampilkan. Isi hanya
            angkanya.
          </p>
        </div>

        <div className="grid gap-4 md:grid-cols-2">
          <Field label="Nomor KTP (NIK)" hint="16 digit. Tidak boleh sama dengan karyawan lain.">
            <input
              className={inputCls}
              inputMode="numeric"
              value={i("no_ktp")}
              onChange={(e) => angka("no_ktp", e.target.value, 16)}
            />
          </Field>

          <Field label="Nomor KK" hint="16 digit.">
            <input
              className={inputCls}
              inputMode="numeric"
              value={i("no_kk")}
              onChange={(e) => angka("no_kk", e.target.value, 16)}
            />
          </Field>

          <Field
            label="NPWP"
            hint="Isi angkanya saja. Titik dan strip hanya tampilan, yang disimpan angka saja."
          >
            <NpwpInput value={i("no_npwp")} onChange={(v) => isi("identitas", "no_npwp", v)} />
          </Field>

          <div className="hidden md:block" />

          <Field label="BPJS Kesehatan" hint="8 sampai 20 digit.">
            <input
              className={inputCls}
              inputMode="numeric"
              value={i("no_bpjs_kesehatan")}
              onChange={(e) => angka("no_bpjs_kesehatan", e.target.value, 20)}
            />
          </Field>

          <Field label="BPJS Ketenagakerjaan" hint="8 sampai 20 digit.">
            <input
              className={inputCls}
              inputMode="numeric"
              value={i("no_bpjs_ketenagakerjaan")}
              onChange={(e) => angka("no_bpjs_ketenagakerjaan", e.target.value, 20)}
            />
          </Field>

          <Field label="Nomor paspor" hint="6 sampai 12 huruf atau angka.">
            <input
              className={inputCls}
              value={i("no_paspor")}
              maxLength={12}
              onChange={(e) =>
                isi(
                  "identitas",
                  "no_paspor",
                  e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, ""),
                )
              }
            />
          </Field>

          <Field label="Masa berlaku paspor">
            <input
              type="date"
              className={inputCls}
              value={i("masa_berlaku_paspor")}
              onChange={(e) => isi("identitas", "masa_berlaku_paspor", e.target.value)}
            />
          </Field>
        </div>
      </section>
    </div>
  );
}
