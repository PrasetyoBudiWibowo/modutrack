import type { DraftData, Isian } from "@/service/hrd/karyawanDraftService";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { Field, inputCls } from "./FieldDraft";
import PilihSelect from "./PilihSelect";
import { useOpsiKontrakPenempatan, useOpsiStruktur } from "./useOpsiKontrak";

type Props = {
  data: DraftData;
  ubahData: (ubah: (lama: DraftData) => DraftData) => void;
};

const teks = (b: Isian, k: string) => (b[k] as string | null | undefined) ?? "";

const STRUKTUR_KOSONG: Isian = { kd_divisi: null, kd_departemen: null, kd_jabatan: null };

type JabatanOpsi = {
  kd_jabatan: string;
  nama_jabatan: string;
  kd_departemen: string | null;
  kd_divisi: string | null;
};

const JENIS_PENEMPATAN_AWAL = "JPN-SISTEM-0001";

const jabatanCocok = (j: JabatanOpsi, kdDept: string, kdDiv: string): boolean => {
  if (j.kd_departemen) {
    if (kdDept) return j.kd_departemen === kdDept;
    if (kdDiv) return j.kd_divisi === kdDiv;

    return true;
  }

  if (j.kd_divisi) return kdDiv ? j.kd_divisi === kdDiv : !kdDept;

  return true;
};

export default function LangkahKontrakPenempatan({ data, ubahData }: Props) {
  const kontrak: Isian = data.kontrak ?? {};
  const penempatan: Isian = data.penempatan ?? {};

  const { opsi, memuat, galat } = useOpsiKontrakPenempatan();

  const kdPerusahaanPenempatan =
    teks(penempatan, "kd_perusahaan") || teks(kontrak, "kd_perusahaan");
  const {
    struktur,
    memuat: memuatStruktur,
    galat: galatStruktur,
  } = useOpsiStruktur(kdPerusahaanPenempatan);

  const jenisKontrak = opsi?.jenis_kontrak.find(
    (j) => j.kd_jenis_kontrak === teks(kontrak, "kd_jenis_kontrak"),
  );
  const perluTanggal = jenisKontrak?.wajib_tanggal === "YA";
  const tanpaTanggal = jenisKontrak?.wajib_tanggal === "TIDAK";

  const patchKontrak = (p: Isian) =>
    ubahData((lama) => {
      const lamaKontrak = lama.kontrak ?? {};
      const baruKontrak = { ...lamaKontrak, ...p };
      const pen = lama.penempatan ?? {};

      // Tanggal selesai penempatan ikut berubah selama belum diubah sendiri (kosong atau masih sama dengan akhir kontrak lama)
      const akhirLama = (lamaKontrak.tgl_selesai as string | null | undefined) ?? "";
      const akhirBaru = (baruKontrak.tgl_selesai as string | null | undefined) ?? "";
      const selesaiPen = (pen.tgl_selesai as string | null | undefined) ?? "";
      const ikut =
        "tgl_selesai" in p &&
        akhirBaru !== akhirLama &&
        (selesaiPen === "" || selesaiPen === akhirLama);

      return {
        ...lama,
        kontrak: baruKontrak,
        ...(ikut ? { penempatan: { ...pen, tgl_selesai: akhirBaru || null } } : {}),
      };
    });

  const jenisAwalAda = !!opsi?.jenis_penempatan.some(
    (j) => j.kd_jenis_penempatan === JENIS_PENEMPATAN_AWAL,
  );

  const patchPenempatan = (p: Isian) =>
    ubahData((lama) => {
      const cur = lama.penempatan ?? {};
      const kdKontrak = lama.kontrak?.kd_perusahaan ?? null;
      const dasar: Isian =
        !cur.kd_perusahaan && kdKontrak && !("kd_perusahaan" in p)
          ? { kd_perusahaan: kdKontrak }
          : {};
      const jenis: Isian =
        jenisAwalAda && !("kd_jenis_penempatan" in p)
          ? { kd_jenis_penempatan: JENIS_PENEMPATAN_AWAL }
          : {};

      const gabung: Isian = { ...cur, ...dasar, ...jenis, ...p };

      // Saat tanggal mulai penempatan diisi, tanggal selesai terisi dari akhir kontrak di perusahaan yang sama
      const akhirKontrak = (lama.kontrak?.tgl_selesai as string | null | undefined) ?? "";
      const sama = (gabung.kd_perusahaan ?? null) === (lama.kontrak?.kd_perusahaan ?? null);

      if ("tgl_mulai" in p && p.tgl_mulai && !gabung.tgl_selesai && akhirKontrak && sama) {
        gabung.tgl_selesai = akhirKontrak;
      }

      return { ...lama, penempatan: gabung };
    });

  const gantiJenisKontrak = (v: string) => {
    const j = opsi?.jenis_kontrak.find((x) => x.kd_jenis_kontrak === v);

    patchKontrak({
      kd_jenis_kontrak: v || null,
      ...(j?.wajib_tanggal === "YA" ? { tgl_efektif: null } : {}),
      ...(j?.wajib_tanggal === "TIDAK" ? { tgl_mulai: null, tgl_selesai: null } : {}),
    });
  };

  const jabatanSaatIni = struktur?.jabatan.find(
    (j) => j.kd_jabatan === teks(penempatan, "kd_jabatan"),
  );

  const gantiDepartemen = (v: string) => {
    const dep = struktur?.departemen.find((d) => d.kd_departemen === v);
    const divBaru = dep?.kd_divisi ?? teks(penempatan, "kd_divisi");

    patchPenempatan({
      kd_departemen: v || null,
      ...(dep?.kd_divisi ? { kd_divisi: dep.kd_divisi } : {}),
      ...(jabatanSaatIni && !jabatanCocok(jabatanSaatIni, v, divBaru) ? { kd_jabatan: null } : {}),
    });
  };

  const gantiDivisi = (v: string) => {
    const dep = struktur?.departemen.find(
      (d) => d.kd_departemen === teks(penempatan, "kd_departemen"),
    );
    const lepasDept = !!dep && dep.kd_divisi !== v;
    const deptBaru = lepasDept ? "" : teks(penempatan, "kd_departemen");

    patchPenempatan({
      kd_divisi: v || null,
      ...(lepasDept ? { kd_departemen: null } : {}),
      ...(jabatanSaatIni && !jabatanCocok(jabatanSaatIni, deptBaru, v) ? { kd_jabatan: null } : {}),
    });
  };

  const gantiJabatan = (v: string) => {
    const j = struktur?.jabatan.find((x) => x.kd_jabatan === v);

    patchPenempatan({
      kd_jabatan: v || null,
      ...(j?.kd_departemen ? { kd_departemen: j.kd_departemen, kd_divisi: j.kd_divisi } : {}),
      ...(!j?.kd_departemen && j?.kd_divisi ? { kd_divisi: j.kd_divisi } : {}),
    });
  };

  const kdDivisi = teks(penempatan, "kd_divisi");
  const departemen = (struktur?.departemen ?? []).filter(
    (d) => !kdDivisi || d.kd_divisi === kdDivisi,
  );

  const kdDepartemen = teks(penempatan, "kd_departemen");
  const jabatan = (struktur?.jabatan ?? []).filter((j) => jabatanCocok(j, kdDepartemen, kdDivisi));
  const jabatanDisaring = jabatan.length < (struktur?.jabatan.length ?? 0);

  const awalKontrak = teks(kontrak, "tgl_mulai") || teks(kontrak, "tgl_efektif");
  const bergabung = teks(kontrak, "tgl_bergabung");
  const acuanPenempatan = bergabung || awalKontrak;

  // Akhir kontrak dipakai sebagai acuan penempatan hanya bila perusahaannya sama
  const akhirKontrakSama =
    perluTanggal && kdPerusahaanPenempatan === teks(kontrak, "kd_perusahaan")
      ? teks(kontrak, "tgl_selesai")
      : "";

  return (
    <div className="space-y-8">
      {galat && (
        <p className="rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
          Pilihan perusahaan dan jenis kontrak gagal dimuat. Muat ulang halaman.
        </p>
      )}

      <section className="space-y-5">
        <div>
          <h2 className="text-lg font-semibold text-gray-800">Kontrak</h2>
          <p className="mt-1 text-sm text-gray-500">
            Kontrak awal wajib diisi karena dari kontrak inilah status kerja karyawan dibuat.
            Kontrak berikutnya (perpanjang, angkat tetap) dikelola dari halaman karyawan.
          </p>
        </div>

        <div className="grid gap-4 md:grid-cols-2">
          <Field label="Perusahaan" wajib>
            <PilihSelect
              options={(opsi?.perusahaan ?? []).map((p) => ({
                value: p.kd_perusahaan,
                label: p.nama,
              }))}
              value={teks(kontrak, "kd_perusahaan")}
              loading={memuat}
              disabled={memuat}
              placeholder={memuat ? "Memuat..." : "Pilih perusahaan"}
              onChange={(v) => patchKontrak({ kd_perusahaan: v || null })}
            />
          </Field>

          <Field label="Jenis kontrak" wajib>
            <PilihSelect
              options={(opsi?.jenis_kontrak ?? []).map((j) => ({
                value: j.kd_jenis_kontrak,
                label: j.nama,
              }))}
              value={teks(kontrak, "kd_jenis_kontrak")}
              loading={memuat}
              disabled={memuat}
              placeholder={memuat ? "Memuat..." : "Pilih jenis kontrak"}
              onChange={gantiJenisKontrak}
            />
          </Field>

          {perluTanggal && (
            <>
              <Field label="Tanggal mulai" wajib>
                <InputTanggal
                  value={teks(kontrak, "tgl_mulai")}
                  onChange={(v) => patchKontrak({ tgl_mulai: v })}
                />
              </Field>

              <Field label="Tanggal selesai" wajib>
                <InputTanggal
                  min={teks(kontrak, "tgl_mulai") || undefined}
                  bukaDi={teks(kontrak, "tgl_mulai") || undefined}
                  value={teks(kontrak, "tgl_selesai")}
                  onChange={(v) => patchKontrak({ tgl_selesai: v })}
                />
              </Field>
            </>
          )}

          {tanpaTanggal && (
            <Field
              label="Tanggal pengangkatan"
              wajib
              hint="Jenis kontrak ini tidak punya tanggal selesai."
            >
              <InputTanggal
                value={teks(kontrak, "tgl_efektif")}
                onChange={(v) => patchKontrak({ tgl_efektif: v })}
              />
            </Field>
          )}

          <Field
            label="Tanggal bergabung"
            hint="Hari pertama karyawan masuk kerja. Boleh berbeda dari awal kontrak; kosongkan bila sama. Juga dipakai sebagai tanggal masuk pertama bila itu dikosongkan."
          >
            <InputTanggal
              min={awalKontrak || undefined}
              max={(perluTanggal && teks(kontrak, "tgl_selesai")) || undefined}
              bukaDi={awalKontrak || undefined}
              value={bergabung}
              onChange={(v) => patchKontrak({ tgl_bergabung: v })}
            />
          </Field>

          <Field label="Nomor kontrak" hint="Harus unik di perusahaan yang sama.">
            <input
              className={inputCls}
              value={teks(kontrak, "nomor_kontrak")}
              maxLength={100}
              onChange={(e) => patchKontrak({ nomor_kontrak: e.target.value })}
            />
          </Field>
        </div>

        <Field label="Keterangan">
          <textarea
            className={`${inputCls} min-h-20`}
            value={teks(kontrak, "keterangan")}
            onChange={(e) => patchKontrak({ keterangan: e.target.value })}
          />
        </Field>

        {jenisKontrak?.wajib_dokumen === "YA" && (
          <p className="text-sm text-gray-500">
            Dokumen kontrak diunggah nanti dari tab Dokumen di halaman karyawan.
          </p>
        )}
      </section>

      <section className="space-y-5 border-t border-gray-100 pt-6">
        <div>
          <h2 className="text-lg font-semibold text-gray-800">Penempatan</h2>
          <p className="mt-1 text-sm text-gray-500">
            Boleh dikosongkan dan diisi nanti dari halaman karyawan. Penempatan utama memerlukan
            kontrak di perusahaan yang sama yang berlaku pada tanggal mulai penempatan, jadi isi
            kontrak di atas lebih dulu. Atasan diatur nanti dari halaman karyawan.
          </p>
        </div>

        <div className="grid gap-4 md:grid-cols-2">
          <div className={memuat || jenisAwalAda ? "md:col-span-2" : undefined}>
            <Field label="Perusahaan">
              <PilihSelect
                options={(opsi?.perusahaan ?? []).map((p) => ({
                  value: p.kd_perusahaan,
                  label: p.nama,
                }))}
                value={kdPerusahaanPenempatan}
                loading={memuat}
                disabled={memuat}
                placeholder={memuat ? "Memuat..." : "Pilih perusahaan"}
                onChange={(v) => patchPenempatan({ kd_perusahaan: v || null, ...STRUKTUR_KOSONG })}
              />
            </Field>
          </div>

          {/* Jenis penempatan otomatis "Penempatan awal" dan tidak ditampilkan; select hanya muncul bila data referensinya tidak ada */}
          {!memuat && !jenisAwalAda && (
            <Field label="Jenis penempatan">
              <PilihSelect
                options={(opsi?.jenis_penempatan ?? []).map((j) => ({
                  value: j.kd_jenis_penempatan,
                  label: j.nama,
                }))}
                value={teks(penempatan, "kd_jenis_penempatan")}
                loading={memuat}
                disabled={memuat}
                placeholder={memuat ? "Memuat..." : "Pilih jenis penempatan"}
                onChange={(v) => patchPenempatan({ kd_jenis_penempatan: v || null })}
              />
            </Field>
          )}

          <Field
            label="Divisi"
            hint={
              galatStruktur ? "Struktur perusahaan gagal dimuat. Muat ulang halaman." : undefined
            }
          >
            <PilihSelect
              options={(struktur?.divisi ?? []).map((d) => ({
                value: d.kd_divisi,
                label: d.nama_divisi,
              }))}
              value={kdDivisi}
              loading={memuatStruktur}
              disabled={!kdPerusahaanPenempatan || memuatStruktur}
              placeholder={
                !kdPerusahaanPenempatan
                  ? "Pilih perusahaan dulu"
                  : memuatStruktur
                    ? "Memuat..."
                    : "Pilih divisi"
              }
              onChange={gantiDivisi}
            />
          </Field>

          <Field label="Departemen">
            <PilihSelect
              options={departemen.map((d) => ({
                value: d.kd_departemen,
                label: d.nama_departemen,
              }))}
              value={teks(penempatan, "kd_departemen")}
              loading={memuatStruktur}
              disabled={!kdPerusahaanPenempatan || memuatStruktur}
              placeholder={!kdPerusahaanPenempatan ? "Pilih perusahaan dulu" : "Pilih departemen"}
              onChange={gantiDepartemen}
            />
          </Field>

          <div className="md:col-span-2">
            <Field
              label="Jabatan"
              wajib
              hint={
                jabatanDisaring
                  ? "Hanya jabatan umum dan jabatan milik departemen/divisi yang dipilih."
                  : "Jabatan milik sebuah departemen akan mengisi departemen dan divisinya otomatis."
              }
            >
              <PilihSelect
                options={jabatan.map((j) => ({ value: j.kd_jabatan, label: j.nama_jabatan }))}
                value={teks(penempatan, "kd_jabatan")}
                loading={memuatStruktur}
                disabled={!kdPerusahaanPenempatan || memuatStruktur}
                placeholder={!kdPerusahaanPenempatan ? "Pilih perusahaan dulu" : "Pilih jabatan"}
                onChange={gantiJabatan}
              />
            </Field>
          </div>

          <Field label="Tanggal mulai" wajib>
            <InputTanggal
              value={teks(penempatan, "tgl_mulai")}
              bukaDi={acuanPenempatan || undefined}
              onChange={(v) => patchPenempatan({ tgl_mulai: v })}
            />
            {acuanPenempatan && teks(penempatan, "tgl_mulai") !== acuanPenempatan && (
              <button
                type="button"
                onClick={() => patchPenempatan({ tgl_mulai: acuanPenempatan })}
                className="mt-1 text-xs font-medium text-blue-600 transition hover:underline"
              >
                {bergabung ? "Samakan dengan tanggal bergabung" : "Samakan dengan awal kontrak"}
              </button>
            )}
          </Field>

          <Field
            label="Tanggal selesai"
            hint={
              akhirKontrakSama
                ? "Terisi otomatis dari akhir kontrak; boleh diubah atau dikosongkan."
                : "Kosongkan bila belum ditentukan."
            }
          >
            <InputTanggal
              min={teks(penempatan, "tgl_mulai") || undefined}
              bukaDi={teks(penempatan, "tgl_mulai") || undefined}
              value={teks(penempatan, "tgl_selesai")}
              onChange={(v) => patchPenempatan({ tgl_selesai: v })}
            />
            {akhirKontrakSama && teks(penempatan, "tgl_selesai") !== akhirKontrakSama && (
              <button
                type="button"
                onClick={() => patchPenempatan({ tgl_selesai: akhirKontrakSama })}
                className="mt-1 text-xs font-medium text-blue-600 transition hover:underline"
              >
                Samakan dengan akhir kontrak
              </button>
            )}
          </Field>

          <Field label="Nomor SK">
            <input
              className={inputCls}
              value={teks(penempatan, "nomor_sk")}
              maxLength={100}
              onChange={(e) => patchPenempatan({ nomor_sk: e.target.value })}
            />
          </Field>

          <Field label="Tanggal SK">
            <InputTanggal
              value={teks(penempatan, "tgl_sk")}
              onChange={(v) => patchPenempatan({ tgl_sk: v })}
            />
          </Field>
        </div>

        <Field label="Alasan atau catatan">
          <textarea
            className={`${inputCls} min-h-20`}
            value={teks(penempatan, "alasan")}
            onChange={(e) => patchPenempatan({ alasan: e.target.value })}
          />
        </Field>
      </section>
    </div>
  );
}
