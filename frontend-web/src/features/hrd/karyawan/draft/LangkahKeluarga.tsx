import type { DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import DaftarBaris from "./DaftarBaris";
import { Field, inputCls } from "./FieldDraft";
import { useOpsiDataPribadi } from "./useOpsiDataPribadi";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

const teks = (b: Isian, k: string) => (b[k] as string | null | undefined) ?? "";

function FormKeluarga({
  baris,
  ubah,
}: {
  baris: Isian;
  ubah: (k: string, v: string | null) => void;
}) {
  const { opsi, memuat, galat } = useOpsiDataPribadi();

  const darurat = teks(baris, "kontak_darurat") === "YA";
  const tanpaHp = darurat && teks(baris, "no_hp").trim() === "";

  return (
    <div className="grid gap-4 md:grid-cols-2">
      <Field
        label="Hubungan"
        wajib
        hint={galat ? "Daftar hubungan gagal dimuat. Muat ulang halaman." : undefined}
      >
        <select
          className={inputCls}
          value={teks(baris, "kd_hubungan")}
          disabled={memuat}
          onChange={(e) => ubah("kd_hubungan", e.target.value)}
        >
          <option value="">{memuat ? "Memuat..." : "Pilih hubungan"}</option>
          {opsi?.hubungan.map((h) => (
            <option key={h.kd_hubungan} value={h.kd_hubungan}>
              {h.nama}
            </option>
          ))}
        </select>
      </Field>

      <Field label="Nama" wajib>
        <input
          className={inputCls}
          value={teks(baris, "nama")}
          maxLength={150}
          onChange={(e) => ubah("nama", e.target.value)}
        />
      </Field>

      <Field label="Jenis kelamin">
        <select
          className={inputCls}
          value={teks(baris, "jenis_kelamin")}
          onChange={(e) => ubah("jenis_kelamin", e.target.value)}
        >
          <option value="">Pilih jenis kelamin</option>
          <option value="L">Laki-laki</option>
          <option value="P">Perempuan</option>
        </select>
      </Field>

      <Field label="Pekerjaan">
        <input
          className={inputCls}
          value={teks(baris, "pekerjaan")}
          maxLength={100}
          onChange={(e) => ubah("pekerjaan", e.target.value)}
        />
      </Field>

      <Field label="Tempat lahir">
        <input
          className={inputCls}
          value={teks(baris, "tempat_lahir")}
          maxLength={100}
          onChange={(e) => ubah("tempat_lahir", e.target.value)}
        />
      </Field>

      <Field label="Tanggal lahir">
        <input
          type="date"
          className={inputCls}
          value={teks(baris, "tgl_lahir")}
          onChange={(e) => ubah("tgl_lahir", e.target.value)}
        />
      </Field>

      <Field label="Nomor HP" hint="Contoh: 081234567890 atau +6281234567890">
        <input
          className={inputCls}
          inputMode="tel"
          value={teks(baris, "no_hp")}
          maxLength={20}
          onChange={(e) => ubah("no_hp", e.target.value.replace(/[^0-9+\s-]/g, ""))}
        />
      </Field>

      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="Tanggungan" hint="Ditanggung karyawan?">
          <select
            className={inputCls}
            value={teks(baris, "tanggungan") || "TIDAK"}
            onChange={(e) => ubah("tanggungan", e.target.value)}
          >
            <option value="TIDAK">Tidak</option>
            <option value="YA">Ya</option>
          </select>
        </Field>

        <Field label="Kontak darurat" hint="Dihubungi saat keadaan darurat?">
          <select
            className={inputCls}
            value={teks(baris, "kontak_darurat") || "TIDAK"}
            onChange={(e) => ubah("kontak_darurat", e.target.value)}
          >
            <option value="TIDAK">Tidak</option>
            <option value="YA">Ya</option>
          </select>
        </Field>
      </div>

      {tanpaHp && (
        <p className="text-sm text-amber-700 md:col-span-2">
          Kontak darurat wajib punya nomor HP. Isi nomor HP di atas.
        </p>
      )}
    </div>
  );
}

export default function LangkahKeluarga({ data, ubahData }: Props) {
  const { opsi } = useOpsiDataPribadi();

  const namaHubungan = (kd: string) => opsi?.hubungan.find((h) => h.kd_hubungan === kd)?.nama ?? "";

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-semibold text-gray-800">Keluarga</h2>
        <p className="mt-1 text-sm text-gray-500">
          Boleh dikosongkan. Tambahkan satu baris untuk tiap anggota keluarga. Baris yang dibiarkan
          kosong diabaikan saat disimpan.
        </p>
      </div>

      <DaftarBaris
        nama="Anggota keluarga"
        baris={data.keluarga ?? []}
        onChange={(b) => ubahData((lama) => ({ ...lama, keluarga: b }))}
        ringkasan={(b) =>
          [namaHubungan(teks(b, "kd_hubungan")), teks(b, "nama")].filter(Boolean).join(" · ")
        }
        kosong="Belum ada anggota keluarga. Klik “Tambah anggota keluarga” bila ingin mengisinya sekarang."
        renderBaris={(b, ubah) => <FormKeluarga baris={b} ubah={ubah} />}
      />
    </div>
  );
}
