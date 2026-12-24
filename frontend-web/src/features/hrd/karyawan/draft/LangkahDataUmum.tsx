import type { DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import { Field, inputCls } from "./FieldDraft";
import InputTanggal from "@/src/components/ui/common/InputTanggal";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

export default function LangkahDataUmum({ data, ubahData }: Props) {
  const umum: Isian = data.umum ?? {};

  const nilai = (k: string) => (umum[k] as string | null | undefined) ?? "";

  const isi = (k: string, v: string) =>
    ubahData((lama) => ({ ...lama, umum: { ...(lama.umum ?? {}), [k]: v } }));

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-semibold text-gray-800">Data umum</h2>
        <p className="mt-1 text-sm text-gray-500">
          Hanya nomor induk dan nama lengkap yang wajib. Isian lain bisa dilengkapi sekarang atau
          nanti. Teks otomatis menjadi huruf besar, kecuali email dan gelar.
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2">
        <Field
          label="Nomor induk"
          wajib
          hint="Huruf, angka, titik, garis miring, dan strip. Harus unik."
        >
          <input
            className={inputCls}
            value={nilai("nomor_induk")}
            maxLength={40}
            onChange={(e) => isi("nomor_induk", e.target.value)}
            placeholder="Contoh: EMP-0001"
          />
        </Field>

        <Field label="Nama lengkap" wajib>
          <input
            className={inputCls}
            value={nilai("nama_lengkap")}
            maxLength={150}
            onChange={(e) => isi("nama_lengkap", e.target.value)}
          />
        </Field>

        <Field label="Nama panggilan">
          <input
            className={inputCls}
            value={nilai("nama_panggilan")}
            maxLength={60}
            onChange={(e) => isi("nama_panggilan", e.target.value)}
          />
        </Field>

        <Field label="Nomor HP" hint="Angka saja, contoh: 081234567890">
          <input
            className={inputCls}
            inputMode="numeric"
            value={nilai("no_hp")}
            maxLength={15}
            onChange={(e) => isi("no_hp", e.target.value.replace(/\D/g, "").slice(0, 15))}
          />
        </Field>

        <Field label="Gelar depan" hint="Ditulis apa adanya, mis. Ir. atau Dr.">
          <input
            data-tanpa-kapital
            className={inputCls}
            value={nilai("gelar_depan")}
            maxLength={40}
            onChange={(e) => isi("gelar_depan", e.target.value)}
          />
        </Field>

        <Field label="Gelar belakang" hint="Ditulis apa adanya, mis. S.Kom. atau M.M.">
          <input
            data-tanpa-kapital
            className={inputCls}
            value={nilai("gelar_belakang")}
            maxLength={40}
            onChange={(e) => isi("gelar_belakang", e.target.value)}
          />
        </Field>

        <Field
          label="Tanggal masuk pertama"
          hint="Boleh dikosongkan. Saat disimpan akan terisi otomatis dari tanggal bergabung (atau awal kontrak)."
        >
          <InputTanggal
            value={nilai("tgl_masuk_pertama")}
            onChange={(v) => isi("tgl_masuk_pertama", v)}
          />
        </Field>
      </div>

      <Field label="Keterangan">
        <textarea
          className={`${inputCls} min-h-24`}
          value={nilai("keterangan")}
          onChange={(e) => isi("keterangan", e.target.value)}
        />
      </Field>
    </div>
  );
}
