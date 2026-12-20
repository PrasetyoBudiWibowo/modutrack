import type { DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import DaftarBaris from "./DaftarBaris";
import { Field, inputCls } from "./FieldDraft";
import { useOpsiDataPribadi } from "./useOpsiDataPribadi";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

const teks = (b: Isian, k: string) => (b[k] as string | null | undefined) ?? "";

function FormRekening({
  baris,
  ubah,
  utama,
  jadikanUtama,
}: {
  baris: Isian;
  ubah: (k: string, v: string | null) => void;
  utama: boolean;
  jadikanUtama: (ya: boolean) => void;
}) {
  const { opsi, memuat, galat } = useOpsiDataPribadi();

  return (
    <div className="grid gap-4 md:grid-cols-2">
      <Field
        label="Bank"
        wajib
        hint={galat ? "Daftar bank gagal dimuat. Muat ulang halaman." : undefined}
      >
        <select
          className={inputCls}
          value={teks(baris, "kd_bank")}
          disabled={memuat}
          onChange={(e) => ubah("kd_bank", e.target.value)}
        >
          <option value="">{memuat ? "Memuat..." : "Pilih bank"}</option>
          {opsi?.bank.map((b) => (
            <option key={b.kd_bank} value={b.kd_bank}>
              {b.nama}
            </option>
          ))}
        </select>
      </Field>

      <Field label="Nomor rekening" wajib hint="Angka saja, 5 sampai 30 digit.">
        <input
          className={inputCls}
          inputMode="numeric"
          value={teks(baris, "no_rekening")}
          onChange={(e) => ubah("no_rekening", e.target.value.replace(/\D/g, "").slice(0, 30))}
        />
      </Field>

      <Field label="Atas nama" wajib hint="Sesuai buku tabungan.">
        <input
          className={inputCls}
          value={teks(baris, "atas_nama")}
          maxLength={150}
          onChange={(e) => ubah("atas_nama", e.target.value)}
        />
      </Field>

      <Field label="Cabang bank">
        <input
          className={inputCls}
          value={teks(baris, "cabang_bank")}
          maxLength={150}
          onChange={(e) => ubah("cabang_bank", e.target.value)}
        />
      </Field>

      <label className="flex items-center gap-2 text-sm text-gray-700 md:col-span-2">
        <input
          type="checkbox"
          className="h-4 w-4 rounded border-gray-300"
          checked={utama}
          onChange={(e) => jadikanUtama(e.target.checked)}
        />
        <span>Rekening utama (untuk pembayaran gaji)</span>
      </label>
    </div>
  );
}

export default function LangkahRekening({ data, ubahData }: Props) {
  const { opsi } = useOpsiDataPribadi();
  const baris = data.rekening ?? [];

  const namaBank = (kd: string) => opsi?.bank.find((b) => b.kd_bank === kd)?.nama ?? "";

  const simpan = (b: Isian[]) => ubahData((lama) => ({ ...lama, rekening: b }));

  // Hanya satu rekening yang boleh utama: memilih satu menurunkan yang lain.
  const aturUtama = (indeks: number, ya: boolean) =>
    simpan(
      baris.map((b, i) =>
        i === indeks ? { ...b, utama: ya ? "YA" : "TIDAK" } : ya ? { ...b, utama: "TIDAK" } : b,
      ),
    );

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-semibold text-gray-800">Rekening</h2>
        <p className="mt-1 text-sm text-gray-500">
          Boleh dikosongkan. Kalau tidak ada yang ditandai utama, rekening pertama otomatis menjadi
          utama. Baris yang dibiarkan kosong diabaikan saat disimpan.
        </p>
      </div>

      <DaftarBaris
        nama="Rekening"
        baris={baris}
        onChange={simpan}
        ringkasan={(b) =>
          [namaBank(teks(b, "kd_bank")), teks(b, "utama") === "YA" ? "Utama" : ""]
            .filter(Boolean)
            .join(" · ")
        }
        kosong="Belum ada rekening. Klik “Tambah rekening” bila ingin mengisinya sekarang."
        renderBaris={(b, ubah, _ubahBanyak, i) => (
          <FormRekening
            baris={b}
            ubah={ubah}
            utama={teks(b, "utama") === "YA"}
            jadikanUtama={(ya) => aturUtama(i, ya)}
          />
        )}
      />
    </div>
  );
}
