import type { DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import type { LevelWilayah } from "@/service/hrd/karyawanReferensiService";
import DaftarBaris from "./DaftarBaris";
import { Field, inputCls } from "./FieldDraft";
import { useWilayah } from "./useWilayah";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

const JENIS = [
  { nilai: "KTP", label: "Sesuai KTP" },
  { nilai: "DOMISILI", label: "Domisili" },
  { nilai: "LAINNYA", label: "Lainnya" },
];

const WILAYAH_KOSONG: Isian = {
  kd_provinsi: null,
  kd_kabupaten_kota: null,
  kd_kecamatan: null,
  mode_desa: null,
  kd_village: null,
  nama_desa_manual: null,
};

const teks = (b: Isian, k: string) => (b[k] as string | null | undefined) ?? "";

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
    <Field label={label} hint={galat ? "Daftar gagal dimuat. Muat ulang halaman." : undefined}>
      <select
        className={inputCls}
        value={nilai}
        disabled={nonaktif || memuat}
        onChange={(e) => onPilih(e.target.value)}
      >
        <option value="">{memuat ? "Memuat..." : placeholder}</option>
        {data.map((o) => (
          <option key={o.id} value={o.id}>
            {o.nama}
          </option>
        ))}
      </select>
    </Field>
  );
}

function FormAlamat({
  baris,
  ubah,
  ubahBanyak,
  jenisTerpakai,
  alamatKtp,
}: {
  baris: Isian;
  ubah: (k: string, v: string | null) => void;
  ubahBanyak: (p: Isian) => void;
  jenisTerpakai: Set<string>;
  alamatKtp: Isian | null;
}) {
  const prov = teks(baris, "kd_provinsi");
  const kota = teks(baris, "kd_kabupaten_kota");
  const kec = teks(baris, "kd_kecamatan");
  const mode = teks(baris, "mode_desa") || "PILIH";

  const angka = (k: string, v: string, maks: number) =>
    ubah(k, v.replace(/\D/g, "").slice(0, maks));

  return (
    <div className="space-y-4">
      <div className="grid gap-4 md:grid-cols-2">
        <Field label="Jenis alamat" wajib hint="Satu jenis hanya boleh satu alamat.">
          <select
            className={inputCls}
            value={teks(baris, "jenis")}
            onChange={(e) => ubah("jenis", e.target.value)}
          >
            <option value="">Pilih jenis alamat</option>
            {JENIS.map((j) => (
              <option
                key={j.nilai}
                value={j.nilai}
                disabled={jenisTerpakai.has(j.nilai) && teks(baris, "jenis") !== j.nilai}
              >
                {j.label}
                {jenisTerpakai.has(j.nilai) && teks(baris, "jenis") !== j.nilai
                  ? " (sudah dipakai)"
                  : ""}
              </option>
            ))}
          </select>
        </Field>

        {teks(baris, "jenis") === "DOMISILI" && alamatKtp && (
          <div className="flex items-end">
            <button
              type="button"
              onClick={() =>
                ubahBanyak({
                  alamat: alamatKtp.alamat ?? null,
                  rt: alamatKtp.rt ?? null,
                  rw: alamatKtp.rw ?? null,
                  kode_pos: alamatKtp.kode_pos ?? null,
                  ...WILAYAH_KOSONG,
                  kd_provinsi: alamatKtp.kd_provinsi ?? null,
                  kd_kabupaten_kota: alamatKtp.kd_kabupaten_kota ?? null,
                  kd_kecamatan: alamatKtp.kd_kecamatan ?? null,
                  mode_desa: alamatKtp.mode_desa ?? null,
                  kd_village: alamatKtp.kd_village ?? null,
                  nama_desa_manual: alamatKtp.nama_desa_manual ?? null,
                })
              }
              className="rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium
                text-gray-700 transition hover:bg-gray-100"
            >
              Samakan dengan alamat KTP
            </button>
          </div>
        )}
      </div>

      <Field label="Alamat" wajib hint="Jalan, nomor, gedung, dan sebagainya.">
        <textarea
          className={`${inputCls} min-h-20`}
          value={teks(baris, "alamat")}
          maxLength={500}
          onChange={(e) => ubah("alamat", e.target.value)}
        />
      </Field>

      <div className="grid gap-4 md:grid-cols-3">
        <Field label="RT">
          <input
            className={inputCls}
            inputMode="numeric"
            value={teks(baris, "rt")}
            onChange={(e) => angka("rt", e.target.value, 5)}
          />
        </Field>

        <Field label="RW">
          <input
            className={inputCls}
            inputMode="numeric"
            value={teks(baris, "rw")}
            onChange={(e) => angka("rw", e.target.value, 5)}
          />
        </Field>

        <Field label="Kode pos" hint="5 digit.">
          <input
            className={inputCls}
            inputMode="numeric"
            value={teks(baris, "kode_pos")}
            onChange={(e) => angka("kode_pos", e.target.value, 5)}
          />
        </Field>
      </div>

      <div className="grid gap-4 md:grid-cols-2">
        <SelectWilayah
          label="Provinsi"
          level="provinsi"
          induk=""
          nilai={prov}
          placeholder="Pilih provinsi"
          onPilih={(v) => ubahBanyak({ ...WILAYAH_KOSONG, kd_provinsi: v || null })}
        />

        <SelectWilayah
          label="Kabupaten/Kota"
          level="kota"
          induk={prov}
          nilai={kota}
          placeholder="Pilih kabupaten/kota"
          onPilih={(v) =>
            ubahBanyak({
              ...WILAYAH_KOSONG,
              kd_provinsi: prov || null,
              kd_kabupaten_kota: v || null,
            })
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
              kd_provinsi: prov || null,
              kd_kabupaten_kota: kota || null,
              kd_kecamatan: v || null,
            })
          }
        />

        <div className="space-y-2">
          {mode === "PILIH" ? (
            <SelectWilayah
              label="Desa/Kelurahan"
              level="desa"
              induk={kec}
              nilai={teks(baris, "kd_village")}
              placeholder="Pilih desa/kelurahan"
              onPilih={(v) =>
                ubahBanyak({
                  mode_desa: v ? "PILIH" : null,
                  kd_village: v || null,
                  nama_desa_manual: null,
                })
              }
            />
          ) : (
            <Field label="Desa/Kelurahan (ketik manual)">
              <input
                className={inputCls}
                value={teks(baris, "nama_desa_manual")}
                maxLength={150}
                onChange={(e) =>
                  ubahBanyak({
                    mode_desa: "MANUAL",
                    kd_village: null,
                    nama_desa_manual: e.target.value,
                  })
                }
              />
            </Field>
          )}

          <button
            type="button"
            disabled={kec === ""}
            onClick={() =>
              mode === "PILIH"
                ? ubahBanyak({ mode_desa: "MANUAL", kd_village: null })
                : ubahBanyak({ mode_desa: "PILIH", nama_desa_manual: null })
            }
            className="text-xs font-medium text-blue-600 transition hover:underline
              disabled:cursor-not-allowed disabled:text-gray-400 disabled:no-underline"
          >
            {mode === "PILIH" ? "Desa tidak ada di daftar? Ketik manual" : "Pilih dari daftar"}
          </button>
        </div>
      </div>
    </div>
  );
}

export default function LangkahAlamat({ data, ubahData }: Props) {
  const baris = data.alamat ?? [];

  const jenisTerpakai = new Set(baris.map((b) => teks(b, "jenis")).filter(Boolean));
  const alamatKtp =
    baris.find((b) => teks(b, "jenis") === "KTP" && teks(b, "alamat") !== "") ?? null;

  return (
    <div className="space-y-5">
      <div>
        <h2 className="text-lg font-semibold text-gray-800">Alamat</h2>
        <p className="mt-1 text-sm text-gray-500">
          Boleh dikosongkan. Satu karyawan bisa punya alamat KTP, domisili, dan alamat lain,
          masing-masing satu. Baris yang dibiarkan kosong diabaikan saat disimpan.
        </p>
      </div>

      <DaftarBaris
        nama="Alamat"
        baris={baris}
        onChange={(b) => ubahData((lama) => ({ ...lama, alamat: b }))}
        ringkasan={(b) => JENIS.find((j) => j.nilai === teks(b, "jenis"))?.label ?? ""}
        kosong="Belum ada alamat. Klik “Tambah alamat” bila ingin mengisinya sekarang."
        renderBaris={(b, ubah, ubahBanyak) => (
          <FormAlamat
            baris={b}
            ubah={ubah}
            ubahBanyak={ubahBanyak}
            jenisTerpakai={jenisTerpakai}
            alamatKtp={alamatKtp}
          />
        )}
      />
    </div>
  );
}
